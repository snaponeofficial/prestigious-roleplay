PCRPlayers = {}

local pending = {}
local sessions = {}

local function licenseIdentifier(playerId)
    for _, identifier in ipairs(GetPlayerIdentifiers(playerId)) do
        if identifier:sub(1, 8) == 'license:' then return identifier end
    end
    return nil
end

local function discordIdentifier(playerId)
    for _, identifier in ipairs(GetPlayerIdentifiers(playerId)) do
        if identifier:sub(1, 8) == 'discord:' then return identifier end
    end
    return nil
end

local function profileAvatar(xPlayer)
    if not xPlayer or not xPlayer.get then return nil end
    local value = xPlayer.get('profile') or xPlayer.get('profile_picture') or xPlayer.get('avatar_url')
    if type(value) == 'string' and value:match('^https?://') then return value end
    return nil
end

local function accountMoney(xPlayer, accountName)
    if not xPlayer or not xPlayer.getAccount then return 0 end
    local account = xPlayer.getAccount(accountName)
    if not account then return 0 end
    return tonumber(account.money or account.amount or 0) or 0
end

local function balances(xPlayer)
    local cash = xPlayer and xPlayer.getMoney and tonumber(xPlayer.getMoney()) or accountMoney(xPlayer, 'money')
    local bank = accountMoney(xPlayer, 'bank')
    return math.max(0, math.floor(cash or 0)), math.max(0, math.floor(bank))
end

local function numericField(xPlayer, fields)
    if not xPlayer then return nil end
    for _, field in ipairs(fields or {}) do
        local value = xPlayer.get and xPlayer.get(field) or nil
        if value == nil and xPlayer.getMeta then value = xPlayer.getMeta(field) end
        if tonumber(value) then return math.max(0, math.floor(tonumber(value))) end
    end
    return nil
end

local function listField(xPlayer, fields, preferredKeys, maximumItems, maximumLength)
    if not xPlayer then return nil end
    for _, field in ipairs(fields or {}) do
        local value = xPlayer.get and xPlayer.get(field) or nil
        if value == nil and xPlayer.getMeta then value = xPlayer.getMeta(field) end
        if type(value) == 'table' then
            local result = {}
            for _, item in pairs(value) do
                local label = type(item) == 'string' and item or nil
                if type(item) == 'table' then
                    for _, key in ipairs(preferredKeys or {}) do
                        if type(item[key]) == 'string' and item[key] ~= '' then label = item[key]; break end
                    end
                end
                if label and #result < maximumItems then result[#result + 1] = label:sub(1, maximumLength) end
            end
            return result
        end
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
    sessions[playerId] = { id = sessionId, playerRef = playerRef, discordRef = discordIdentifier(playerId) }
    enqueue({ event = 'connected', session_id = sessionId, player_ref = playerRef, discord_ref = sessions[playerId].discordRef, occurred_at = os.date('!%Y-%m-%dT%H:%M:%SZ') })
    return sessions[playerId]
end

function PCRPlayers.characterSelected(playerId, xPlayer)
    local session = sessions[playerId] or PCRPlayers.track(playerId)
    if not session or not xPlayer then return end
    local job = xPlayer.getJob and xPlayer.getJob() or nil
    local firstName = xPlayer.get and xPlayer.get('firstName') or nil
    local lastName = xPlayer.get and xPlayer.get('lastName') or nil
    local cash, bank = balances(xPlayer)
    enqueue({
        event = 'character_selected', session_id = session.id, player_ref = session.playerRef,
        discord_ref = session.discordRef,
        character_ref = xPlayer.identifier, first_name = firstName, last_name = lastName,
        occupation = job and job.name or nil, avatar_url = profileAvatar(xPlayer),
        cash_balance = cash, bank_balance = bank, wealth = cash + bank,
        wanted_points = numericField(xPlayer, Config.WantedScoreFields),
        kills = numericField(xPlayer, Config.KillFields), deaths = numericField(xPlayer, Config.DeathFields),
        properties = listField(xPlayer, Config.PropertyFields, { 'label', 'name', 'property' }, 100, 160),
        vehicles = listField(xPlayer, Config.VehicleFields, { 'plate', 'label', 'name', 'model' }, 200, 160),
        achievements = listField(xPlayer, Config.AchievementFields, { 'label', 'name', 'title' }, 50, 120),
        occurred_at = os.date('!%Y-%m-%dT%H:%M:%SZ')
    })
end

AddEventHandler('esx:playerLoaded', function(playerId, xPlayer)
    PCRPlayers.characterSelected(playerId, xPlayer)
end)

AddEventHandler('playerDropped', function()
    local playerId = source
    local session = sessions[playerId]
    if not session then return end
    enqueue({ event = 'disconnected', session_id = session.id, player_ref = session.playerRef, discord_ref = session.discordRef, occurred_at = os.date('!%Y-%m-%dT%H:%M:%SZ') })
    sessions[playerId] = nil
end)

CreateThread(function()
    while true do Wait(Config.PlayerFlushIntervalMs); PCRPlayers.flush() end
end)

CreateThread(function()
    while true do
        Wait(Config.LeaderboardSyncIntervalMs)
        local ESX = exports['es_extended']:getSharedObject()
        for playerId in pairs(sessions) do
            local xPlayer = ESX.GetPlayerFromId(playerId)
            if xPlayer then PCRPlayers.characterSelected(playerId, xPlayer) end
        end
    end
end)
