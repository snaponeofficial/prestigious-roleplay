Config = {}

Config.ApiBaseUrl = GetConvar('pr_websync_url', 'http://127.0.0.1:8000/api/v1')
Config.ApiKey = GetConvar('pr_websync_key', '')
Config.ApiSecret = GetConvar('pr_websync_secret', '')
Config.InstanceKey = GetConvar('pr_websync_instance', 'main')
Config.ServerVersion = GetConvar('pr_websync_version', 'development')
Config.NextRestartIso = nil

Config.HeartbeatIntervalMs = 30000
Config.PlayerFlushIntervalMs = 5000
Config.MaximumBatchSize = 100
Config.RequestTimeoutMs = 10000
Config.MaximumRetries = 5
Config.RetryBaseMs = 1000
Config.Debug = false

-- Production requires HTTPS. Local HTTP is accepted only for loopback development.
Config.RequireHttps = true
