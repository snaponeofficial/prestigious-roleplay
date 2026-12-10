-- Standalone combat tracking stores persistent kill/death deltas through the
-- signed website API and does not require a separate statistics resource.
PCRCombatConfig = {
    Enabled = true,
    ReportCooldownSeconds = 5,
    MaximumKillDistance = 1000.0
}
