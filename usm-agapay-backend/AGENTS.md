# Project Knowledge

## Timezone

- App timezone = `UTC` (config/app.php)
- All schedule storage and comparison happens in **Philippine Time (Asia/Manila, UTC+8)**
- `OfficeScheduleService::isOfficeOpen()` converts `$now` to `Asia/Manila` before extracting `dayOfWeek` and `currentTime`
- Tests must set `Carbon::setTestNow()` to UTC times that map to the intended PH time (e.g., `02:00 UTC` = `10:00 PH`)

## Office Hours Enforcement

- `OfficeScheduleService::isOfficeOpen()`: core check, accepts optional `$now` for testability
- `ensureOfficeIsOpen()`: throws `ValidationException` with `office` key
- System admin bypasses all hour checks
- No schedule = open by default
- Scheduled day with `is_closed=true` = closed
- `createForClient` checks the service's office; runtime actions check `current_office_id`
- **Ticket transfers check only the destination office** (`TransferService::transfer`); a closed source office never blocks a transfer out
- Clients can always cancel their own tickets (bypassed)
