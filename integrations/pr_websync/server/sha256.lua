local MASK = 0xffffffff
local K = {
    0x428a2f98,0x71374491,0xb5c0fbcf,0xe9b5dba5,0x3956c25b,0x59f111f1,0x923f82a4,0xab1c5ed5,
    0xd807aa98,0x12835b01,0x243185be,0x550c7dc3,0x72be5d74,0x80deb1fe,0x9bdc06a7,0xc19bf174,
    0xe49b69c1,0xefbe4786,0x0fc19dc6,0x240ca1cc,0x2de92c6f,0x4a7484aa,0x5cb0a9dc,0x76f988da,
    0x983e5152,0xa831c66d,0xb00327c8,0xbf597fc7,0xc6e00bf3,0xd5a79147,0x06ca6351,0x14292967,
    0x27b70a85,0x2e1b2138,0x4d2c6dfc,0x53380d13,0x650a7354,0x766a0abb,0x81c2c92e,0x92722c85,
    0xa2bfe8a1,0xa81a664b,0xc24b8b70,0xc76c51a3,0xd192e819,0xd6990624,0xf40e3585,0x106aa070,
    0x19a4c116,0x1e376c08,0x2748774c,0x34b0bcb5,0x391c0cb3,0x4ed8aa4a,0x5b9cca4f,0x682e6ff3,
    0x748f82ee,0x78a5636f,0x84c87814,0x8cc70208,0x90befffa,0xa4506ceb,0xbef9a3f7,0xc67178f2
}

local function ror(value, bits)
    return ((value >> bits) | (value << (32 - bits))) & MASK
end

local function word(a, b, c, d)
    return (((a << 24) | (b << 16) | (c << 8) | d) & MASK)
end

local function bytes(value)
    return string.char((value >> 24) & 255, (value >> 16) & 255, (value >> 8) & 255, value & 255)
end

local function digest(message, raw)
    local bitLength = #message * 8
    message = message .. string.char(0x80)
    message = message .. string.rep('\0', (56 - (#message % 64)) % 64)
    local high = math.floor(bitLength / 4294967296)
    local low = bitLength & MASK
    message = message .. bytes(high) .. bytes(low)

    local h = {0x6a09e667,0xbb67ae85,0x3c6ef372,0xa54ff53a,0x510e527f,0x9b05688c,0x1f83d9ab,0x5be0cd19}
    for offset = 1, #message, 64 do
        local w = {}
        for i = 0, 15 do
            local p = offset + i * 4
            w[i] = word(message:byte(p), message:byte(p + 1), message:byte(p + 2), message:byte(p + 3))
        end
        for i = 16, 63 do
            local s0 = ror(w[i - 15], 7) ~ ror(w[i - 15], 18) ~ (w[i - 15] >> 3)
            local s1 = ror(w[i - 2], 17) ~ ror(w[i - 2], 19) ~ (w[i - 2] >> 10)
            w[i] = (w[i - 16] + s0 + w[i - 7] + s1) & MASK
        end
        local a,b,c,d,e,f,g,hh = table.unpack(h)
        for i = 0, 63 do
            local s1 = ror(e, 6) ~ ror(e, 11) ~ ror(e, 25)
            local ch = (e & f) ~ ((~e) & g)
            local t1 = (hh + s1 + ch + K[i + 1] + w[i]) & MASK
            local s0 = ror(a, 2) ~ ror(a, 13) ~ ror(a, 22)
            local maj = (a & b) ~ (a & c) ~ (b & c)
            local t2 = (s0 + maj) & MASK
            hh,g,f,e,d,c,b,a = g,f,e,(d + t1) & MASK,c,b,a,(t1 + t2) & MASK
        end
        h[1]=(h[1]+a)&MASK; h[2]=(h[2]+b)&MASK; h[3]=(h[3]+c)&MASK; h[4]=(h[4]+d)&MASK
        h[5]=(h[5]+e)&MASK; h[6]=(h[6]+f)&MASK; h[7]=(h[7]+g)&MASK; h[8]=(h[8]+hh)&MASK
    end
    local result = ''
    for i = 1, 8 do result = result .. bytes(h[i]) end
    if raw then return result end
    return (result:gsub('.', function(char) return string.format('%02x', char:byte()) end))
end

local function hmac(key, message)
    if #key > 64 then key = digest(key, true) end
    key = key .. string.rep('\0', 64 - #key)
    local outer, inner = {}, {}
    for i = 1, 64 do
        local value = key:byte(i)
        outer[i] = string.char(value ~ 0x5c)
        inner[i] = string.char(value ~ 0x36)
    end
    return digest(table.concat(outer) .. digest(table.concat(inner) .. message, true), false)
end

PCRSha256 = { digest = digest, hmac = hmac }
