PCRApi = {}

local function log(message)
    print(('[pr_websync] %s'):format(message))
end

local function nonce()
    return ('%x-%x-%x'):format(os.time(), GetGameTimer(), math.random(0, 0x7fffffff))
end

local function isSecureUrl(url)
    return url:sub(1, 8) == 'https://' or url:match('^http://127%.0%.0%.1') or url:match('^http://localhost')
end

local function send(path, body, attempt, callback)
    attempt = attempt or 0
    local timestamp = tostring(os.time())
    local requestNonce = nonce()
    local signature = PCRSha256.hmac(Config.ApiSecret, timestamp .. '.' .. requestNonce .. '.' .. body)
    local headers = {
        ['Content-Type'] = 'application/json',
        ['Accept'] = 'application/json',
        ['X-PCR-Key'] = Config.ApiKey,
        ['X-PCR-Timestamp'] = timestamp,
        ['X-PCR-Nonce'] = requestNonce,
        ['X-PCR-Signature'] = signature
    }

    PerformHttpRequest(Config.ApiBaseUrl .. path, function(status, response)
        if status >= 200 and status < 300 then
            if Config.Debug then log(('POST %s accepted (%s)'):format(path, status)) end
            if callback then callback(true, status, response) end
            return
        end

        if attempt < Config.MaximumRetries then
            local delay = math.min(Config.RetryBaseMs * (2 ^ attempt), 30000)
            log(('POST %s failed (%s); retrying in %sms'):format(path, status, delay))
            SetTimeout(delay, function() send(path, body, attempt + 1, callback) end)
        else
            log(('POST %s abandoned after %s attempts (last status %s)'):format(path, attempt + 1, status))
            if callback then callback(false, status, response) end
        end
    end, 'POST', body, headers, { timeout = Config.RequestTimeoutMs })
end

function PCRApi.post(path, payload, callback)
    if Config.ApiKey == '' or Config.ApiSecret == '' then
        log('Sync skipped: configure ApiKey and ApiSecret in config.lua.')
        if callback then callback(false, 0, nil) end
        return
    end
    if Config.RequireHttps and not isSecureUrl(Config.ApiBaseUrl) then
        log('Sync blocked: HTTPS is required for non-loopback API URLs.')
        if callback then callback(false, 0, nil) end
        return
    end
    send(path, json.encode(payload), 0, callback)
end
