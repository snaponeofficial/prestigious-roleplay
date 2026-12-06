fx_version 'cerulean'
game 'gta5'

name 'pr_websync'
author 'Prestigious City Reborn'
description 'Secure, asynchronous website synchronization for ESX and OneSync'
version '1.0.0'

server_only 'yes'
lua54 'yes'

server_scripts {
    'config.lua',
    'server/sha256.lua',
    'server/api.lua',
    'server/players.lua',
    'server/heartbeat.lua',
    'server/main.lua'
}

dependency 'es_extended'
