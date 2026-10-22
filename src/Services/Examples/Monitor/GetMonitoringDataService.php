<?php

namespace DocuSign\Services\Examples\Monitor;

use DateTime;
use DocuSign\Monitor\Api\DocuMonitorApi;
use DocuSign\Monitor\Api\DocuMonitorApi\StreamOptions;
use DocuSign\Monitor\Client\ApiException;
use DocuSign\Services\MonitorApiClientService;

class GetMonitoringDataService
{
    /**
     * Method to get and display all of your organization’s monitoring data.
     * @param MonitorApiClientService $clientService
     * @return array
     */
    public static function getMonitoringData(MonitorApiClientService $clientService): array
    {
        // Create an ApiClient and construct API headers
        $apiClient = $clientService->getApiClient();
        $organizationId = $clientService->getOrganizationId();

        #ds-snippet-start:Monitor1Step3
        try {
            // Get monitoring data
            $datasetApi = new DocuMonitorApi($apiClient);
            $cursorDate = new \DateTime();
            $cursorDate->modify('-1 year');
            $cursor = $cursorDate->format('Y-m-d') . "T00:00:00Z";
            $complete = false;
            $options = new StreamOptions();
            $options->setLimit(2000);
            $monitoringLogs = array();

            // First call the endpoint with no cursor to get the first records.
            // After each call, save the cursor and use it to make the next
            // call from the point where the previous one left off when iterating through
            // the monitoring records
            do {
                $options->setCursor($cursor);
                $cursoredResult = $datasetApi->streamWithHttpInfo($organizationId, $options);

                $remaining = $cursoredResult[2]['X-RateLimit-Remaining'][0]
                    ?? $cursoredResult[2]['x-ratelimit-remaining'][0]
                    ?? null;
                $reset = $cursoredResult[2]['X-RateLimit-Reset'][0]
                    ?? $cursoredResult[2]['x-ratelimit-reset'][0]
                    ?? null;

                if ($remaining !== null && $reset !== null) {
                    $resetInstant = (new DateTime())->setTimestamp((int)$reset);
                    error_log("API calls remaining: $remaining");
                    error_log("Next Reset: " . $resetInstant->format(\DateTime::ATOM));
                }

                $endCursor = $cursoredResult[0]->getEndCursor();

                // If the endCursor from the response is the same as the one that you already have,
                // it means that you have reached the
                // end of the records
                if ($endCursor === $cursor) {
                    $complete = true;
                } else {
                    $cursor = $endCursor;
                    $resultData = $cursoredResult[0]->getResultData();
                    $resultCount = is_array($resultData) ? count($resultData) : 0;
                    if (!empty($resultData)) {
                        foreach ($resultData as $resultRow) {
                            $rowArray = \DocuSign\Monitor\ObjectSerializer::sanitizeForSerialization($resultRow);
                            $monitoringLogs[] = $rowArray;
                        }
                    }
                }
            } while (!$complete);
        } catch (ApiException $e) {
            $clientService->showErrorTemplate($e);
            exit;
        }
        #ds-snippet-end:Monitor1Step3

        return $monitoringLogs;
    }
}
