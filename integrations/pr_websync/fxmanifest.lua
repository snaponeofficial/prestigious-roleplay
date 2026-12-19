fx_version 'cerulean'
game 'gta5'

name 'pr_websync'
author 'Prestigious City Reborn'
description 'Secure, asynchronous website synchronization for ESX and OneSync'
version '1.0.0'

lua54 'yes'

ui_page 'html/avatar.html'

files {
    'html/avatar.html',
    'html/avatar.js'
}

shared_scripts {
    'shared/avatar_config.lua',
    'shared/combat_config.lua'
}

client_scripts {
    'client/avatar.lua',
    'client/combat.lua'
}

server_scripts {
    'config.lua',
    'server/sha256.lua',
    'server/api.lua',
    'server/players.lua',
    'server/avatar.lua',
    'server/heartbeat.lua',
    'server/automations.lua',
    'server/main.lua'
}

dependency 'es_extended'
