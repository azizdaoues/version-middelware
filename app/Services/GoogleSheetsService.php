<?php
namespace App\Services;

use Google_Client;
use Google_Service_Sheets;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;

class GoogleSheetsService
{
    protected $client;
    protected $service;
    protected $spreadsheetId;
    protected $sheetName;

    public function __construct()
    {
        $this->client = new \Google\Client();
        $this->client->setApplicationName('Laravel Google Sheets Integration');
        $this->client->setScopes([Sheets::SPREADSHEETS]);
        $this->client->setAuthConfig(storage_path('app/google-credentials.json'));
        $this->service = new Sheets($this->client);
        $this->spreadsheetId = env('GOOGLE_SHEET_ID'); // Set this in your .env
        $this->sheetName = env('GOOGLE_SHEET_NAME', 'Sheet1'); // Set this in your .env
    }

    public function addUserRow($user)
    {
        $values = [
            [
                $user->name,
                $user->email,
                $user->subscription_expire_at ?? '',
            ]
        ];
        $body = new ValueRange([
            'values' => $values
        ]);
        $range = $this->sheetName . '!A1:D1';
        $params = ['valueInputOption' => 'RAW'];
        $this->service->spreadsheets_values->append(
            $this->spreadsheetId,
            $range,
            $body,
            $params
        );
    }
}
