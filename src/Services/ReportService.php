<?php

namespace App\Services;

use App\Models\Report;
use App\Repositories\SheetsRepository;
use DateTime;

class ReportService
{
    private SheetsRepository $sheetsRepo;
    private CalendarService $calendarService;

    public function __construct(
        SheetsRepository $sheetsRepo,
        CalendarService $calendarService
    ) {
        $this->sheetsRepo = $sheetsRepo;
        $this->calendarService = $calendarService;
    }

    /**
     * Create and save report
     */
    public function createReport(array $data): bool
    {
        error_log("=== START createReport ===");
        error_log("Input data: " . json_encode($data, JSON_UNESCAPED_UNICODE));
        
        // Build report from data
        try {
            $report = Report::fromArray($data);
            error_log("Report created from array successfully");
        } catch (\Exception $e) {
            error_log("ERROR: Failed to create report from array: " . $e->getMessage());
            return false;
        }

        // Determine day type
        try {
            $dayType = $this->calendarService->getDayType($report->getDate());
            $report->setDayType($dayType);
            error_log("Day type set: $dayType");
        } catch (\Exception $e) {
            error_log("ERROR: Failed to set day type: " . $e->getMessage());
            return false;
        }

        // Validate report
        if (!$this->validateReport($report)) {
            error_log("ERROR: Report validation failed");
            error_log("Report data: " . json_encode($report->toArray(), JSON_UNESCAPED_UNICODE));
            return false;
        }
        error_log("Report validation passed");

        // NO DUPLICATE CHECK - managers can submit multiple reports per day for different projects

        // Save to Google Sheets
        error_log("Attempting to save report to Google Sheets...");
        $result = $this->sheetsRepo->saveReport($report);
        
        if ($result) {
            error_log("Report saved successfully!");
        } else {
            error_log("ERROR: Failed to save report to Google Sheets");
        }
        
        error_log("=== END createReport ===");
        return $result;
    }

    /**
     * Validate report data
     */
    private function validateReport(Report $report): bool
    {
        error_log("Validating report...");
        
        // Required fields
        if (!$report->getDate()) {
            error_log("Validation failed: Date is missing");
            return false;
        }
        error_log("✓ Date: " . $report->getDate()?->format('Y-m-d'));

        if (!$report->getManager()) {
            error_log("Validation failed: Manager is missing");
            return false;
        }
        error_log("✓ Manager: " . $report->getManager());
        
        if (!$report->getTelegramId()) {
            error_log("Validation failed: Telegram ID is missing");
            return false;
        }
        error_log("✓ Telegram ID: " . $report->getTelegramId());

        // City is required, but category and project are optional
        if (!$report->getCity()) {
            error_log("Validation failed: City is missing");
            return false;
        }
        error_log("✓ City: " . $report->getCity());

        // Numeric values should be >= 0
        if (
            $report->getSuccessfulCalls() < 0 ||
            $report->getLeadsTransferred() < 0 ||
            $report->getShowsOrganized() < 0 ||
            $report->getOwnerMeetings() < 0 ||
            $report->getCrmAdded() < 0 ||
            $report->getSiteAdded() < 0 ||
            $report->getEdits() < 0
        ) {
            error_log("Validation failed: Negative numeric values");
            return false;
        }
        
        // Percentage values should be 0-100
        if (
            $report->getCallsAcceptedLine() < 0 || $report->getCallsAcceptedLine() > 100 ||
            $report->getCallsAcceptedForward() < 0 || $report->getCallsAcceptedForward() > 100
        ) {
            error_log("Validation failed: Percentage values must be 0-100");
            return false;
        }
        
        error_log("✓ All numeric values are valid");

        error_log("Report validation successful!");
        return true;
    }


    /**
     * Get available cities
     */
    public function getCities(): array
    {
        return $this->sheetsRepo->getCities();
    }

    /**
     * Get categories for city
     */
    public function getCategoriesByCity(string $city): array
    {
        return $this->sheetsRepo->getCategoriesByCity($city);
    }

    /**
     * Get projects by city and category
     */
    public function getProjectsByFilter(string $city, string $category): array
    {
        return $this->sheetsRepo->getProjectsByFilter($city, $category);
    }

    /**
     * Get all active managers
     */
    public function getManagers(): array
    {
        return $this->sheetsRepo->getManagers();
    }

    /**
     * Check if city has categories
     */
    public function cityHasCategories(string $city): bool
    {
        $categories = $this->getCategoriesByCity($city);
        return !empty($categories);
    }

    /**
     * Check if city+category has projects
     */
    public function hasProjects(string $city, string $category): bool
    {
        $projects = $this->getProjectsByFilter($city, $category);
        return !empty($projects);
    }
}
