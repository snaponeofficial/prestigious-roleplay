PCRPlayers = {}

local pending = {}
local sessions = {}

local function licenseIdentifier(playerId)
    for _, identifier in ipairs(GetPlayerIdentifiers(playerId)) do
        if identifier:sub(1, 8) == 'license:' then return identifier end
    end
    return nil
end

local function enqueue(event)
    pending[#pending + 1] = event
    if #pending >= Config.MaximumBatchSize then PCRPlayers.flush() end
end

function PCRPlayers.flush()
    if #pending == 0 then return end
    local batch = {}
    while #pending > 0 and #batch < Config.MaximumBatchSize do
        batch[#batch + 1] = table.remove(pending, 1)
    end
    PCRApi.post('/integrations/fivem/player-events', { events = batch }, function(success)
        if not success then
            for i = #batch, 1, -1 do table.insert(pending, 1, batch[i]) end
        end
    end)
end

AddEventHandler('playerConnecting', function()
    PCRPlayers.track(source)
end)

function PCRPlayers.track(playerId)
    if sessions[playerId] then return sessions[playerId] end
    local playerRef = licenseIdentifier(playerId)
    if not playerRef then return end
    local sessionId = ('%s:%s:%s'):format(os.time(), playerId, math.random(100000, 999999))
    sessions[playerId] = { id = sessionId, playerRef = playerRef }
    enqueue({ event = 'connected', session_id = sessionId, player_ref = playerRef, occurred_at = os.date('!%Y-%m-%dT%H:%M:%SZ') })
    return sessions[playerId]
end

function PCRPlayers.characterSelected(playerId, xPlayer)
    local session = sessions[playerId] or PCRPlayers.track(playerId)
    if not session or not xPlayer then return end
    local job = xPlayer.getJob and xPlayer.getJob() or nil
    local firstName = xPlayer.get and xPlayer.get('firstName') or nil
    local lastName = xPlayer.get and xPlayer.get('lastName') or nil
    enqueue({
        event = 'character_selected', session_id = session.id, player_ref = session.playerRef,
        character_ref = xPlayer.identifier, first_name = firstName, last_name = lastName,
        occupation = job and job.name or nil, occurred_at = os.date('!%Y-%m-%dT%H:%M:%SZ')
    })
end

AddEventHandler('esx:playerLoaded', function(playerId, xPlayer)
    PCRPlayers.characterSelected(playerId, xPlayer)
end)

AddEventHandler('playerDropped', function()
    local playerId = source
    local session = sessions[playerId]
    if not session then return end
    enqueue({ event = 'disconnected', session_id = session.id, player_ref = session.playerRef, occurred_at = os.date('!%Y-%m-%dT%H:%M:%SZ') })
    sessions[playerId] = nil
end)

RegisterCommand('linkweb', function(source, args)
    if source == 0 then return end
    local code = args[1]
    if not code or #code ~= 8 then
        TriggerClientEvent('chat:addMessage', source, { args = { 'Prestigious City', 'Usage: /linkweb YOURCODE' } })
        return
    end
    local ESX = exports['es_extended']:getSharedObject()
    local xPlayer = ESX.GetPlayerFromId(source)
    if not xPlayer or not xPlayer.identifier then return end
    PCRApi.post('/integrations/fivem/link-account', { code = string.upper(code), character_ref = xPlayer.identifier }, function(success, status)
        local message = success and 'Your character is now linked to your website account.' or ('Linking failed. Verify the code and try again. (' .. tostring(status) .. ')')
        TriggerClientEvent('chat:addMessage', source, { args = { 'Prestigious City', message } })
    end)
end, false)

CreateThread(function()
    while true do Wait(Config.PlayerFlushIntervalMs); PCRPlayers.flush() end
end)
