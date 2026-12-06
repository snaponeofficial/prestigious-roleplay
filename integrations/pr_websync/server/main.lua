math.randomseed(os.time() + GetGameTimer())

AddEventHandler('onResourceStart', function(resource)
    if resource ~= GetCurrentResourceName() then return end
    print(('[pr_websync] Started instance "%s".'):format(Config.InstanceKey))
    SetTimeout(2000, function()
        local ESX = exports['es_extended']:getSharedObject()
        for _, playerId in ipairs(GetPlayers()) do
            local numericId = tonumber(playerId)
            PCRPlayers.track(numericId)
            local xPlayer = ESX.GetPlayerFromId(numericId)
            if xPlayer then PCRPlayers.characterSelected(numericId, xPlayer) end
        end
        PCRPlayers.flush()
    end)
end)

AddEventHandler('onResourceStop', function(resource)
    if resource ~= GetCurrentResourceName() then return end
    PCRPlayers.flush()
    PCRHeartbeat.send('offline')
end)
