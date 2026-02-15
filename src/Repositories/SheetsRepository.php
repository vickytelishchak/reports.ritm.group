<?php

namespace App\Repositories;

use App\Config;
use App\Models\Report;
use Google\Client as GoogleClient;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;

class SheetsRepository
{
    private Sheets $sheetsService;
    private string $spreadsheetId;
    private array $cache = [];

    public function __construct(?string $spreadsheetId = null, ?string $credentialsPath = null)
    {
        $config = Config::getInstance();

        $client = new GoogleClient();
        $client->setApplicationName('Telegram Report Bot');
        $client->setScopes([Sheets::SPREADSHEETS]);
        $client->setAuthConfig($credentialsPath ?? $config->getGoogleCredentialsPath());

        $this->sheetsService = new Sheets($client);
        $this->spreadsheetId = $spreadsheetId ?? $config->getSpreadsheetId();
    }

    /**
     * Save report to RAW_EVENTS sheet
     * Now with 19 columns (A-S)
     */
    public function saveReport(Report $report): bool
    {
        $values = [
            [
                $report->getTimestamp(),                    // A
                $report->getDate()?->format('Y-m-d'),       // B
                $report->getDayType(),                      // C
                $report->getManager(),                      // D
                $report->getTelegramId(),                   // E
                $report->getCity(),                         // F
                $report->getCategory() ?? '',               // G
                $report->getProject() ?? '',                // H
                $report->getSuccessfulCalls(),              // I
                $report->getLeadsTransferred(),             // J
                $report->getShowsOrganized(),               // K
                $report->getOwnerMeetings(),                // L
                $report->getCrmAdded(),                     // M
                $report->getSiteAdded(),                    // N
                $report->getEdits(),                        // O
                $report->getCallsAcceptedLine(),            // P - % на лінії
                $report->getCallsAcceptedForward(),         // Q - % на переадресації
                $report->getCallsOnForward(),               // S - NEW: кількість на переадресації
            ]
        ];

        error_log("Saving report to RAW_EVENTS: " . json_encode($values));

        $body = new ValueRange(['values' => $values]);
        $params = ['valueInputOption' => 'RAW'];

        try {
            $this->sheetsService->spreadsheets_values->append(
                $this->spreadsheetId,
                'RAW_EVENTS!A:S',  // Extended to S (19 columns)
                $body,
                $params
            );
            error_log("Report saved successfully!");
            return true;
        } catch (\Exception $e) {
            error_log("Failed to save report: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all active projects
     */
    public function getProjects(): array
    {
        if (isset($this->cache['projects'])) {
            return $this->cache['projects'];
        }

        try {
            $response = $this->sheetsService->spreadsheets_values->get(
                $this->spreadsheetId,
                'PROJECTS!A2:D'
            );

            $projects = [];
            foreach ($response->getValues() as $row) {
                if (isset($row[3]) && strtolower($row[3]) === 'true') {
                    $projects[] = [
                        'city' => $row[0] ?? '',
                        'category' => $row[1] ?? '',
                        'project' => $row[2] ?? '',
                        'active' => true,
                    ];
                }
            }

            $this->cache['projects'] = $projects;
            return $projects;
        } catch (\Exception $e) {
            error_log("Failed to get projects: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all active managers from MANAGERS sheet
     */
    public function getManagers(): array
    {
        if (isset($this->cache['managers'])) {
            return $this->cache['managers'];
        }

        try {
            $response = $this->sheetsService->spreadsheets_values->get(
                $this->spreadsheetId,
                'MANAGERS!A2:C'
            );

            $managers = [];
            foreach ($response->getValues() as $row) {
                if (isset($row[2]) && strtolower(trim($row[2])) === 'true') {
                    $tgId = trim($row[0] ?? '');
                    $name = trim($row[1] ?? '');
                    
                    if (empty($tgId) || empty($name)) {
                        continue;
                    }
                    
                    $managers[] = [
                        'telegram_id' => $tgId,
                        'name' => $name,
                        'active' => true,
                    ];
                }
            }

            $this->cache['managers'] = $managers;
            return $managers;
        } catch (\Exception $e) {
            error_log("Failed to get managers: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get projects by city and category
     */
    public function getProjectsByFilter(string $city, string $category): array
    {
        $allProjects = $this->getProjects();
        
        $filtered = array_filter($allProjects, function($project) use ($city, $category) {
            return $project['city'] === $city 
                && $project['category'] === $category
                && !empty($project['project']);
        });
        
        return array_values($filtered);
    }

    /**
     * Get unique cities
     */
    public function getCities(): array
    {
        if (isset($this->cache['cities'])) {
            return $this->cache['cities'];
        }

        $projects = $this->getProjects();
        $cities = array_unique(array_column($projects, 'city'));
        
        $cities = array_filter($cities, function($city) {
            return !empty($city);
        });
        
        sort($cities);

        $this->cache['cities'] = array_values($cities);
        return $this->cache['cities'];
    }

    /**
     * Get categories for a specific city
     */
    public function getCategoriesByCity(string $city): array
    {
        $projects = $this->getProjects();
        
        $categories = array_filter($projects, function($project) use ($city) {
            return $project['city'] === $city;
        });

        $categoryNames = array_unique(array_column($categories, 'category'));
        
        $categoryNames = array_filter($categoryNames, function($cat) {
            return !empty($cat);
        });
        
        sort($categoryNames);

        return array_values($categoryNames);
    }

    /**
     * Check if report already exists
     * Checks by: Date + Manager (+ Project if specified)
     */
    public function reportExists(string $manager, string $date, ?string $project): bool
    {
        error_log("=== reportExists START ===");
        error_log("Looking for: Manager='$manager', Date=$date, Project=" . ($project ?? 'null'));
        
        try {
            $response = $this->sheetsService->spreadsheets_values->get(
                $this->spreadsheetId,
                'RAW_EVENTS!B:H'
            );

            $values = $response->getValues();
            
            if (empty($values)) {
                error_log("RAW_EVENTS is empty - no duplicates");
                error_log("=== reportExists END: false ===");
                return false;
            }
            
            error_log("Found " . count($values) . " rows in RAW_EVENTS");

            foreach ($values as $i => $row) {
                error_log("Row $i: " . json_encode($row, JSON_UNESCAPED_UNICODE));
                
                // RAW_EVENTS structure (starting from column B):
                // row[0] = Date (B)
                // row[1] = Day_Type (C)
                // row[2] = Manager (D)
                // row[3] = TG_ID (E)
                // row[4] = City (F)
                // row[5] = Category (G)
                // row[6] = Project (H)
                
                $dateMatch = isset($row[0]) && $row[0] === $date;
                $managerMatch = isset($row[2]) && $row[2] === $manager;
                
                error_log("  Date match: " . ($dateMatch ? 'YES' : 'NO') . " (row[0]='" . ($row[0] ?? 'null') . "' vs '$date')");
                error_log("  Manager match: " . ($managerMatch ? 'YES' : 'NO') . " (row[2]='" . ($row[2] ?? 'null') . "' vs '$manager')");
                
                if (!$dateMatch || !$managerMatch) {
                    error_log("  → Skipping (no match)");
                    continue;
                }
                
                error_log("  → FOUND matching date+manager!");
                
                if ($project === null || $project === '') {
                    error_log("  Project is null/empty - this IS a duplicate");
                    error_log("=== reportExists END: true ===");
                    return true;
                }
                
                $rowProject = $row[6] ?? '';
                error_log("  Comparing projects: searching='$project' vs row='$rowProject'");
                
                if ($rowProject === $project) {
                    error_log("  Projects match - duplicate!");
                    error_log("=== reportExists END: true ===");
                    return true;
                }
                
                error_log("  Projects don't match - keep checking");
            }

            error_log("No duplicates found");
            error_log("=== reportExists END: false ===");
            return false;
        } catch (\Exception $e) {
            error_log("Failed to check report existence: " . $e->getMessage());
            error_log("=== reportExists END: false (error) ===");
            return false;
        }
    }

    /**
     * Save raw row to RAW_EVENTS — dynamic columns, no model binding
     */
    public function saveRawRow(array $row): bool
    {
        $body = new ValueRange(['values' => [$row]]);
        $params = ['valueInputOption' => 'RAW'];

        error_log("saveRawRow: spreadsheet_id={$this->spreadsheetId}, columns=" . count($row));

        try {
            $this->sheetsService->spreadsheets_values->append(
                $this->spreadsheetId,
                'RAW_EVENTS!A:Z',
                $body,
                $params
            );
            error_log("saveRawRow: success");
            return true;
        } catch (\Exception $e) {
            error_log("saveRawRow FAILED: " . $e->getMessage());
            error_log("saveRawRow spreadsheet_id: " . $this->spreadsheetId);
            return false;
        }
    }

    /**
     * Get manager info by Telegram ID (dept2)
     * MANAGERS sheet: A=telegram_id, B=name, C=active, D=team
     * PROJECTS sheet: A=team, B=city, C=category, D=active
     *
     * Returns: name, team, city (from PROJECTS), categories (from PROJECTS)
     */
    public function getManagerByTelegramId(string $telegramId): ?array
    {
        try {
            // 1. Find manager in MANAGERS sheet
            $managersResponse = $this->sheetsService->spreadsheets_values->get(
                $this->spreadsheetId,
                'MANAGERS!A2:D'
            );

            $managersValues = $managersResponse->getValues();
            if (empty($managersValues)) {
                error_log("getManagerByTelegramId: MANAGERS sheet is empty");
                return null;
            }

            $managerName = null;
            $managerTeam = null;

            foreach ($managersValues as $row) {
                $tgId = trim($row[0] ?? '');
                $active = strtolower(trim($row[2] ?? ''));

                if ($tgId === $telegramId && $active === 'true') {
                    $managerName = trim($row[1] ?? '');
                    $managerTeam = trim($row[3] ?? '');
                    break;
                }
            }

            if ($managerName === null) {
                error_log("getManagerByTelegramId: manager not found for tg_id=$telegramId");
                return null;
            }

            // 2. Get categories and city from PROJECTS sheet by team
            $projectsResponse = $this->sheetsService->spreadsheets_values->get(
                $this->spreadsheetId,
                'PROJECTS!A2:D'
            );

            $projectsValues = $projectsResponse->getValues();
            $categories = [];
            $city = '';

            if (!empty($projectsValues)) {
                foreach ($projectsValues as $row) {
                    $rowTeam = trim($row[0] ?? '');
                    $rowCity = trim($row[1] ?? '');
                    $rowCategory = trim($row[2] ?? '');
                    $rowActive = strtolower(trim($row[3] ?? ''));

                    if ($rowTeam === $managerTeam && $rowActive === 'true') {
                        if (!empty($rowCategory) && !in_array($rowCategory, $categories)) {
                            $categories[] = $rowCategory;
                        }
                        if (!empty($rowCity) && empty($city)) {
                            $city = $rowCity;
                        }
                    }
                }
            }

            error_log("getManagerByTelegramId: found manager=$managerName, team=$managerTeam, city=$city, categories=" . implode(',', $categories));

            return [
                'telegram_id' => $telegramId,
                'name' => $managerName,
                'team' => $managerTeam,
                'city' => $city,
                'categories' => array_values($categories),
            ];
        } catch (\Exception $e) {
            error_log("getManagerByTelegramId FAILED: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Clear cache
     */
    public function clearCache(): void
    {
        $this->cache = [];
    }
}