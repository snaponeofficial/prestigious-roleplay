local function licenseIdentifier(playerId)
    for _, identifier in ipairs(GetPlayerIdentifiers(playerId)) do
        if identifier:sub(1, 8) == 'license:' then return identifier end
    end
    return nil
end

RegisterNetEvent('pr_websync:avatarCaptured', function(imageData)
    local playerId = source
    if not PCRAvatarConfig.Enabled or type(imageData) ~= 'string' or #imageData > PCRAvatarConfig.MaximumDataLength then return end
    if not imageData:match('^data:image/jpeg;base64,') and not imageData:match('^data:image/png;base64,') then return end
    local ESX = exports['es_extended']:getSharedObject()
    local xPlayer = ESX.GetPlayerFromId(playerId)
    local playerRef = licenseIdentifier(playerId)
    if not xPlayer or not playerRef or not xPlayer.identifier then return end
    PCRApi.post('/integrations/fivem/avatar', {
        player_ref = playerRef,
        character_ref = xPlayer.identifier,
        image_data = imageData
    }, function(success, _, response)
        if not success or not response then return end
        local decoded = json.decode(response)
        local avatarUrl = decoded and decoded.data and decoded.data.avatar_url
        if type(avatarUrl) == 'string' and xPlayer.set then xPlayer.set('avatar_url', avatarUrl) end
    end)
end)
