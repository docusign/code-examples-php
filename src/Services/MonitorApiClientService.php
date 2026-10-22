<?php

namespace DocuSign\Services;

use DocuSign\Monitor\Client\ApiClient;
use DocuSign\Monitor\Client\ApiException;
use DocuSign\Monitor\Configuration;
use DocuSign\Controllers\BaseController;
use DocuSign\eSign\Client\ApiClient as EsignApiClient;
use DocuSign\eSign\Configuration as EsignConfiguration;

class MonitorApiClientService
{
    /**
     * DocuSign API Client
     */
    public ApiClient $apiClient;

    /**
     * Router Service
     */
    public RouterService $routerService;

    /**
     * Create a new controller instance.
     *
     * @param $args
     * @return void
     */
    public function __construct($args)
    {
        # Construct your API headers
        # Exceptions will be caught by the calling function
        #ds-snippet-start:MonitorPHPStep2
        $config = new Configuration();
        $accessToken = $_SESSION['ds_access_token'];

        $config->setAccessToken($accessToken);
        $config->setHost('https://api-d.docusign.com');
        $config->addDefaultHeader('Authorization', 'Bearer ' . $accessToken);
        $config->addDefaultHeader("Content-Type", "application/json");
        $this->apiClient = new ApiClient($config);
        #ds-snippet-end:MonitorPHPStep2

        $this->routerService = new RouterService();
    }

    public function getApiClient(): ApiClient
    {
        return $this->apiClient;
    }

    /**
     * Retrieve organization id from session or user info.
     *
     * @return string|null
     */
    public function getOrganizationId(): ?string
    {
        if (!empty($_SESSION['ds_organization_id'])) {
            return $_SESSION['ds_organization_id'];
        }

        $accessToken = $_SESSION['ds_access_token'] ?? null;
        if (!$accessToken) {
            return null;
        }

        try {
            $eSignClient = new EsignApiClient(new EsignConfiguration());
            $userInfo = $eSignClient->getUserInfo($accessToken);
            $accounts = $userInfo[0]->getAccounts();
            $organization = $accounts[0]->getOrganization();
            $organizationId = $organization ? $organization->getOrganizationId() : null;

            if (!empty($organizationId)) {
                $_SESSION['ds_organization_id'] = $organizationId;
            }

            return $organizationId;
        } catch (\Throwable $th) {
            return null;
        }
    }

    /**
     * Redirect user to the error page
     *
     * @param ApiException $e
     * @return void
     */
    public function showErrorTemplate(ApiException $e): void
    {
        $body = $e->getResponseBody();
        if ($e->getCode()==403 && empty($body)) {
            $GLOBALS['twig']->display(
                'error.html',
                [
                    'error_code' => " ",
                    'error_message' => "Please enable DocuSign Monitor in your account. See <a "
                        . "target=_BLANK href='https://developers.docusign.com/docs/monitor-api/how-to"
                        . "/enable-monitor/'>How to enable DocuSign Monitor for your organization</a> for details."
                ]
            );
        } else {
            $GLOBALS['twig']->display(
                'error.html',
                [
                'error_code' => $body->errorCode ?? unserialize($body)->errorCode,
                'error_message' => $body->message ?? unserialize($body)->message,
                'common_texts' => ManifestService::getCommonTexts()
                ]
            );
        }
    }

     /**
     * Redirect user to results page
     *
     * @param $codeExampleText array
     * @param null $results
     * @param $message string
     * @return void
     */
    public function showDoneTemplateFromManifest(array $codeExampleText, $results = null, string $message = null): void
    {
        if ($message == null) {
            $message = $codeExampleText["ResultsPageText"];
        }

        $GLOBALS['twig']->display('example_done.html', [
            'title' => $codeExampleText["ExampleName"],
            'h1' => $codeExampleText["ExampleName"],
            'message' => $message,
            'json' => $results,
            'common_texts' => ManifestService::getCommonTexts()
        ]);
        exit;
    }

    /**
     * Redirect user to the error page
     *
     * @param $title string
     * @param $headline string
     * @param $message string
     * @param $results
     * @return void
     */
    public function showDoneTemplate(string $title, string $headline, string $message, $results = null): void
    {
        $GLOBALS['twig']->display(
            'example_done.html',
            [
                'title' => $title,
                'h1' => $headline,
                'message' => $message,
                'json' => $results,
                'common_texts' => ManifestService::getCommonTexts()
            ]
        );
        exit;
    }

    /**
     * Redirect user to the auth page
     *
     * @param $eg
     * @return void
     */
    public function needToReAuth($eg): void
    {
        $this->routerService->flash('Sorry, you need to re-authenticate.');
        # We could store the parameters of the requested operation
        # so it could be restarted automatically.
        # But since it should be rare to have a token issue here,
        # we'll make the user re-enter the form data after
        # authentication.
        $_SESSION['eg'] = $GLOBALS['app_url'] . 'index.php?page=' . $eg;
        header('Location: ' . $GLOBALS['app_url'] . 'index.php?page=' . BaseController::LOGIN_REDIRECT);
        exit;
    }
}
