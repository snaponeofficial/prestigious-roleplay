local function occurrence(prefix, suffix)
    return ('%s:%s:%s'):format(prefix, os.time(), suffix or Config.InstanceKey)
end

local function publish(eventName, values, occurrenceId)
    values = type(values) == 'table' and values or {}
    values.event = eventName
    values.occurrence_id = occurrenceId or occurrence(eventName)
    PCRApi.post('/integrations/fivem/automation-events', values)
end

AddEventHandler('txAdmin:events:scheduledRestart', function(eventData)
    if type(eventData) ~= 'table' or type(eventData.secondsRemaining) ~= 'number' then return end
    local minutes = math.max(0, math.floor(eventData.secondsRemaining / 60))
    publish('restart_countdown', { restart_minutes = minutes }, ('tx-restart:%s:%s'):format(os.date('!%Y-%m-%d'), eventData.secondsRemaining))
end)

AddEventHandler('txAdmin:events:serverShuttingDown', function(eventData)
    publish('restart_countdown', { restart_minutes = 0 }, occurrence('tx-shutdown'))
end)

AddEventHandler('onResourceStart', function(resource)
    if resource ~= GetCurrentResourceName() then return end
    SetTimeout(5000, function()
        publish('restart_completed', {}, occurrence('resource-start'))
    end)
end)

exports('announceHappyHour', function(title, occurrenceId)
    publish('happy_hour', { title = tostring(title or 'Happy Hour') }, occurrenceId)
end)

exports('announceBonusRewards', function(title, occurrenceId)
    publish('bonus_rewards', { title = tostring(title or 'Bonus Rewards') }, occurrenceId)
end)
