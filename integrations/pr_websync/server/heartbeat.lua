PCRHeartbeat = {}

local startedAt = os.time()

function PCRHeartbeat.send(state)
    PCRApi.post('/integrations/fivem/heartbeat', {
        instance_key = Config.InstanceKey,
        state = state or 'online',
        players_online = #GetPlayers(),
        max_players = GetConvarInt('sv_maxclients', 48),
        uptime_seconds = math.max(0, os.time() - startedAt),
        last_restart_at = os.date('!%Y-%m-%dT%H:%M:%SZ', startedAt),
        next_restart_at = Config.NextRestartIso,
        version = Config.ServerVersion
    })
end

CreateThread(function()
    Wait(2000)
    while true do PCRHeartbeat.send('online'); Wait(Config.HeartbeatIntervalMs) end
end)
