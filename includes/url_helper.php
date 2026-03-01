<?php

if (!function_exists('getBaseUrl')) {
    function getBaseUrl(): string
    {
        static $baseUrl = null;

        if ($baseUrl !== null) {
            return $baseUrl;
        }

        $projectRoot = realpath(__DIR__ . '/..');
        $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;

        if ($projectRoot !== false && $documentRoot !== false) {
            $projectRoot = str_replace('\\', '/', $projectRoot);
            $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');

            if (strpos($projectRoot, $documentRoot) === 0) {
                $relativePath = substr($projectRoot, strlen($documentRoot));
                $relativePath = trim(str_replace('\\', '/', $relativePath), '/');
                $baseUrl = $relativePath === '' ? '' : '/' . $relativePath;
                return $baseUrl;
            }
        }

        $baseUrl = '';
        return $baseUrl;
    }
}

