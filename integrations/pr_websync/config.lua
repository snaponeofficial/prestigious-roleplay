Config = {}

Config.ApiBaseUrl = GetConvar('pr_websync_url', 'http://127.0.0.1:8000/api/v1')
Config.ApiKey = GetConvar('pr_websync_key', '')
Config.ApiSecret = GetConvar('pr_websync_secret', '')
Config.InstanceKey = GetConvar('pr_websync_instance', 'main')
Config.ServerVersion = GetConvar('pr_websync_version', 'development')
Config.NextRestartIso = nil

Config.HeartbeatIntervalMs = 30000
Config.PlayerFlushIntervalMs = 5000
Config.LeaderboardSyncIntervalMs = 300000
Config.MaximumBatchSize = 100
Config.RequestTimeoutMs = 10000
Config.MaximumRetries = 5
Config.RetryBaseMs = 1000
Config.Debug = false

-- The first numeric ESX player value found here becomes the public wanted score.
-- Add your custom wanted resource's player-data key if it uses a different name.
Config.WantedScoreFields = { 'wanted_points', 'wanted_score', 'criminal_points' }

-- Optional profile fields. Add the data keys used by your own ESX resources.
-- Missing values remain "not synchronized" on the website instead of becoming zero.
Config.KillFields = { 'kills', 'player_kills' }
Config.DeathFields = { 'deaths', 'player_deaths' }
Config.PropertyFields = { 'properties', 'owned_properties' }
Config.VehicleFields = { 'vehicles', 'owned_vehicles' }
Config.AchievementFields = { 'achievements', 'badges' }

-- Production requires HTTPS. Local HTTP is accepted only for loopback development.
Config.RequireHttps = true
