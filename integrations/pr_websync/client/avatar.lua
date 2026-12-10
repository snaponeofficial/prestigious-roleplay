local capturing = false
local lastCaptureAt = 0
local activeHeadshot = nil

local function cleanup()
    if activeHeadshot and IsPedheadshotValid(activeHeadshot) then UnregisterPedheadshot(activeHeadshot) end
    activeHeadshot = nil
    capturing = false
end

local function captureAvatar(force)
    if not PCRAvatarConfig.Enabled or capturing then return end
    if not force and lastCaptureAt > 0 and GetGameTimer() - lastCaptureAt < PCRAvatarConfig.CaptureCooldownMs then return end
    local ped = PlayerPedId()
    if not DoesEntityExist(ped) then return end
    capturing = true
    activeHeadshot = RegisterPedheadshot(ped)
    local expiresAt = GetGameTimer() + 7000
    while activeHeadshot and (not IsPedheadshotReady(activeHeadshot) or not IsPedheadshotValid(activeHeadshot)) do
        Wait(100)
        if GetGameTimer() >= expiresAt then cleanup(); return end
    end
    local texture = GetPedheadshotTxdString(activeHeadshot)
    if not texture or texture == '' then cleanup(); return end
    SendNUIMessage({ action = 'captureAvatar', imageUrl = ('https://nui-img/%s/%s?v=%s'):format(texture, texture, GetGameTimer()) })
end

RegisterNUICallback('avatarReady', function(data, callback)
    local imageData = data and data.imageData
    if type(imageData) == 'string' and #imageData <= PCRAvatarConfig.MaximumDataLength and imageData:match('^data:image/') then
        lastCaptureAt = GetGameTimer()
        TriggerServerEvent('pr_websync:avatarCaptured', imageData)
    end
    cleanup()
    callback({ ok = true })
end)

RegisterNUICallback('avatarFailed', function(_, callback)
    cleanup()
    callback({ ok = true })
end)

RegisterNetEvent('esx:playerLoaded', function()
    Wait(PCRAvatarConfig.CaptureDelayMs)
    captureAvatar(true)
end)

RegisterNetEvent('pr_websync:refreshAvatar', function() captureAvatar(true) end)
AddEventHandler('skinchanger:modelLoaded', function()
    Wait(2000)
    captureAvatar(false)
end)
RegisterCommand('refreshavatar', function() captureAvatar(true) end, false)
exports('captureCharacterAvatar', function() captureAvatar(true) end)

CreateThread(function()
    Wait(PCRAvatarConfig.CaptureDelayMs)
    local ESX = exports['es_extended']:getSharedObject()
    if ESX.IsPlayerLoaded and ESX.IsPlayerLoaded() then captureAvatar(true) end
end)
