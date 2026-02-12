<?php

namespace App\Models;

use DateTime;

class Report
{
    private ?string $timestamp = null;
    private ?DateTime $date = null;
    private ?string $dayType = null;
    private ?string $manager = null;
    private ?int $telegramId = null;
    private ?string $city = null;
    private ?string $category = null;
    private ?string $project = null;
    
    // Metric fields
    private int $successfulCalls = 0;
    private int $leadsTransferred = 0;
    private int $showsOrganized = 0;
    private int $ownerMeetings = 0;
    private int $crmAdded = 0;
    private int $siteAdded = 0;
    private int $edits = 0;
    
    // Call acceptance percentages (0-100)
    private int $callsAcceptedLine = 0;
    private int $callsAcceptedForward = 0;
    
    // NEW: Call counts
    private int $callsOnLine = 0;
    private int $callsOnForward = 0;

    public function __construct()
    {
        $this->timestamp = (new DateTime())->format('Y-m-d H:i:s');
    }

    public static function fromArray(array $data): self
    {
        $report = new self();
        
        if (isset($data['date'])) {
            $report->setDate(new DateTime($data['date']));
        }
        
        $report->setManager($data['manager'] ?? null);
        $report->setTelegramId($data['telegram_id'] ?? null);
        $report->setCity($data['city'] ?? null);
        $report->setCategory($data['category'] ?? null);
        $report->setProject($data['project'] ?? null);
        $report->setLeadsTransferred($data['leads_transferred'] ?? 0);
        $report->setShowsOrganized($data['shows_organized'] ?? 0);
        $report->setOwnerMeetings($data['owner_meetings'] ?? 0);
        $report->setCrmAdded($data['crm_added'] ?? 0);
        $report->setSiteAdded($data['site_added'] ?? 0);
        $report->setEdits($data['edits'] ?? 0);
        $report->setSuccessfulCalls($data['successful_calls'] ?? 0);
        $report->setCallsAcceptedForward($data['calls_accepted_forward'] ?? 0);
        $report->setCallsOnLine($data['calls_on_line'] ?? 0);
        $report->setCallsOnForward($data['calls_on_forward'] ?? 0);
        
        return $report;
    }

    // Getters
    public function getTimestamp(): ?string { return $this->timestamp; }
    public function getDate(): ?DateTime { return $this->date; }
    public function getDayType(): ?string { return $this->dayType; }
    public function getManager(): ?string { return $this->manager; }
    public function getTelegramId(): ?int { return $this->telegramId; }
    public function getCity(): ?string { return $this->city; }
    public function getCategory(): ?string { return $this->category; }
    public function getProject(): ?string { return $this->project; }
    public function getLeadsTransferred(): int { return $this->leadsTransferred; }
    public function getShowsOrganized(): int { return $this->showsOrganized; }
    public function getOwnerMeetings(): int { return $this->ownerMeetings; }
    public function getCrmAdded(): int { return $this->crmAdded; }
    public function getSiteAdded(): int { return $this->siteAdded; }
    public function getEdits(): int { return $this->edits; }
    public function getSuccessfulCalls(): int { return $this->successfulCalls; }
    public function getCallsAcceptedForward(): int { return $this->callsAcceptedForward; }
    public function getCallsOnLine(): int { return $this->callsOnLine; }
    public function getCallsOnForward(): int { return $this->callsOnForward; }

    // Setters
    public function setDate(?DateTime $date): void { $this->date = $date; }
    public function setDayType(?string $dayType): void { $this->dayType = $dayType; }
    public function setManager(?string $manager): void { $this->manager = $manager; }
    public function setTelegramId(?int $telegramId): void { $this->telegramId = $telegramId; }
    public function setCity(?string $city): void { $this->city = $city; }
    public function setCategory(?string $category): void { $this->category = $category; }
    public function setProject(?string $project): void { $this->project = $project; }
    public function setLeadsTransferred(int $leadsTransferred): void { $this->leadsTransferred = $leadsTransferred; }
    public function setShowsOrganized(int $showsOrganized): void { $this->showsOrganized = $showsOrganized; }
    public function setOwnerMeetings(int $ownerMeetings): void { $this->ownerMeetings = $ownerMeetings; }
    public function setCrmAdded(int $crmAdded): void { $this->crmAdded = $crmAdded; }
    public function setSiteAdded(int $siteAdded): void { $this->siteAdded = $siteAdded; }
    public function setEdits(int $edits): void { $this->edits = $edits; }
    public function setSuccessfulCalls(int $successfulCalls): void { $this->successfulCalls = $successfulCalls; }
    public function setCallsAcceptedForward(int $callsAcceptedForward): void { $this->callsAcceptedForward = $callsAcceptedForward; }
    public function setCallsOnLine(int $callsOnLine): void { $this->callsOnLine = $callsOnLine; }
    public function setCallsOnForward(int $callsOnForward): void { $this->callsOnForward = $callsOnForward; }

    public function toArray(): array
    {
        $date = $report->getDate(); 
        
        $googleDate = $date 
            ? ($date->getTimestamp() / 86400) + 25569 
            : null;
        
        $values = [
            [
                $report->getTimestamp(), // A
                $googleDate,             // B — ДАТА
                $report->getDayType(),   // C
                $report->getManager(),   // D
                $report->getTelegramId(),// E
                $report->getCity(),      // F
                $report->getCategory() ?? '',
                $report->getProject() ?? '',
                $report->getLeadsTransferred(),
                $report->getShowsOrganized(),
                $report->getOwnerMeetings(),
                $report->getCrmAdded(),
                $report->getSiteAdded(),
                $report->getEdits(),
                $report->getSuccessfulCalls(),
                $report->getCallsAcceptedLine(),
                $report->getCallsAcceptedForward(),
                $report->getCallsOnForward(),
            ]
        ];
    }
}