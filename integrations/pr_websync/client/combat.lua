local wasDead = false

local function killerServerId(ped)
    local killerPed = GetPedSourceOfDeath(ped)
    if not killerPed or killerPed == 0 or not IsPedAPlayer(killerPed) then return nil end
    local playerIndex = NetworkGetPlayerIndexFromPed(killerPed)
    if playerIndex == -1 then return nil end
    local serverId = GetPlayerServerId(playerIndex)
    if serverId <= 0 then return nil end
    return serverId
end

CreateThread(function()
    while true do
        Wait(250)
        if PCRCombatConfig.Enabled then
            local ped = PlayerPedId()
            local isDead = DoesEntityExist(ped) and IsEntityDead(ped)
            if isDead and not wasDead then
                wasDead = true
                TriggerServerEvent('pr_websync:combatDeath', killerServerId(ped))
            elseif not isDead and wasDead then
                wasDead = false
                TriggerServerEvent('pr_websync:combatAlive')
            end
        end
    end
end)
