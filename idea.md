# PRESTIGIOUS CITY REBORN — Official Website & Community Management Platform

## 1. Project Overview

Build a production-ready, full-stack official website for **Prestigious City Reborn**, a Filipino FiveM roleplay community.

Use the attached website mockup as the primary visual reference and the provided Prestigious City Reborn logo as the official branding.

The website must serve as a centralized platform where players can:

- View real-time FiveM server status.
- Connect directly to the city.
- View online players and player statistics.
- Read patch notes and announcements.
- Browse official roleplay rules.
- Discover jobs, businesses and community information.
- View their player profiles.
- Access donation packages.
- Contact server support.

Administrators must be able to manage website content and community information without manually editing source code.

## 2. Technology Stack

### Frontend
- Next.js with App Router
- React
- TypeScript
- Tailwind CSS
- shadcn/ui
- Lucide React icons
- Motion for subtle animations
- TanStack Query
- Recharts for statistics and analytics

### Backend
- Laravel REST API
- MySQL or MariaDB
- Redis for caching and queues
- Laravel Sanctum for authentication
- Laravel Reverb for real-time updates where necessary

### Integrations
- FiveM Server API
- txAdmin, where supported
- ESX Framework
- Discord OAuth2
- Discord Bot API
- Exclusive donator Discord for arranging community support; no website payment gateway

Use current stable, mutually compatible dependency versions.

## 3. UI/UX Design Requirements

Follow the attached mockup closely while refining it into a professional, modern and responsive website.

The website should look like an established gaming community platform, not a generic AI-generated gaming template.

### Brand Identity

- Official name: Prestigious City Reborn
- Primary color: `#EC4899`
- Secondary color: `#9333EA`
- Background: `#09090E`
- Card background: `#13111B`
- Elevated surfaces: `#1B1725`
- Primary text: `#F8FAFC`
- Secondary text: `#9CA3AF`
- Accent gold: `#E9C46A`
- Online status: `#22C55E`
- Offline status: `#EF4444`

### Design Style

- Premium dark gaming aesthetic.
- Cinematic Los Santos-inspired backgrounds.
- Clean layouts with generous spacing.
- Subtle purple and pink gradients.
- Restrained glow effects.
- Thin, elegant card borders.
- Consistent typography and iconography.
- Professional dashboard components.
- High-quality background images.
- Smooth but minimal transitions.
- Clear visual hierarchy.

Avoid excessive neon effects, oversized icons, unnecessary gradients, excessive rounded corners, repetitive card designs and distracting animations.

Use the original logo without distorting, stretching or unnecessarily modifying it.

### Typography

- Headings: Space Grotesk or Outfit.
- Body text: Inter or Geist.
- Statistics: Tabular numerical typography.

The entire website must be responsive across desktops, laptops, tablets and mobile devices.

## 4. Navigation

Create a professional sticky navigation bar.

Left:
- Prestigious City Reborn logo
- Official brand name

Center:
- Home
- Server Info
- Players
- Community
- RP Rules
- Patch Notes
- Donations

Right:
- Join Discord
- Play Now
- Login / Player Account

Server Info dropdown:
- Server Status
- Server Statistics
- Getting Started
- Jobs & Businesses

Community dropdown:
- Announcements
- Staff Directory
- Official Streamers
- Leaderboards
- Support

Use a responsive mobile navigation drawer.

## 5. Homepage

### Hero Section

Create a cinematic full-width hero using a high-quality sunset cityscape with skyscrapers, palm trees and sports vehicles.

Display the official Prestigious City Reborn logo prominently.

Headline:

**YOUR STORY. YOUR CITY. YOUR LEGACY.**

Subtitle:

A serious and immersive Filipino roleplay community where every decision shapes your story.

Primary buttons:
- Join the City
- Join Discord

Additional information:
- Serious Roleplay
- Fair & Balanced Gameplay
- Active Staff Team
- Continuous Development

Use a dark overlay to maintain readability.

### Live Server Status

Place an elegant live server status panel on the right side of the desktop hero.

Display:
- Online, offline or maintenance status
- Current players / maximum slots
- Server population progress bar
- Peak players in the last 24 hours
- Server uptime
- Next scheduled restart
- Last successful synchronization
- Connect button

Never hardcode live statistics in production.

### Server Statistics Bar

Display:
- Registered players
- Currently online players
- Peak concurrent players
- Active characters
- Server uptime
- Next restart

Use real backend data.

### Latest Patch Notes

Display the most recent published update with:
- Cover image
- Version number
- Update title
- Publication date
- Short description
- Update category
- Deployment status
- Read full patch notes button

### Roleplay Rules Preview (get the information here https://prestigious-roleplay-2.gitbook.io/ )

Display quick navigation cards:
- General Rules
- Roleplay Guidelines
- Combat Rules
- Criminal Roleplay
- Fair Play & Exploits
- Penalties & Punishments

### Getting Started

Create a four-step onboarding section:

01. Join our Discord

02. Install FiveM

03. Connect to the city

04. Create your character

### Announcements

Show the latest official announcements, upcoming events and maintenance notices.

### Support the City

Display a professional community support section linking to the donation and transparency pages.

### Footer

Include:
- Official logo
- Quick navigation
- Discord
- Facebook
- TikTok
- YouTube
- Terms of Service
- Privacy Policy
- Community Guidelines
- Copyright information

## 6. Server Status & Statistics

Route: `/server/status`

Build a dedicated real-time server monitoring dashboard.

Display:
- Server availability
- Current player count
- Maximum player capacity
- Player capacity percentage
- Peak players
- Average concurrent players
- Total registered accounts
- Total registered characters
- Server uptime
- Last restart
- Next scheduled restart
- Current server version
- Maintenance announcements

### Analytics

Provide interactive charts for:
- Player population over time
- Daily peak players
- New player registrations
- Active players
- Server availability

Time filters:
- 24 hours
- 7 days
- 30 days
- 90 days

Display loading, offline, stale-data and unavailable-data states properly.

## 7. Player Directory

Route: `/players`

Create a searchable and filterable player directory.

Public player information:
- Character name
- Temporary server ID when online
- Online/offline status
- Public occupation, if enabled
- Total playtime, if publicly visible

Filters:
- Online
- Offline
- Occupation
- Playtime

Do not expose sensitive information such as:
- Rockstar license identifiers
- IP addresses
- Steam identifiers
- Discord identifiers
- Private inventories
- Bank balances
- Player coordinates
- Administrative records

Respect player privacy and roleplay metagaming rules.

Allow administrators to control which player information is publicly visible.

## 8. Player Account Dashboard

Route: `/account`

Allow players to authenticate using Discord OAuth2 and securely link their Discord account to their FiveM account.

Do not trust a manually submitted character identifier as proof of ownership.

Player dashboard:
- Profile overview
- Linked characters
- Character information
- Total playtime
- First joined date
- Last active date
- Current occupation
- Owned vehicles
- Owned properties
- Donation history
- Active support tickets
- Account notifications

Only display private game information to the verified owner and authorized staff.

Players must not be able to modify their in-game money, inventory, jobs or character permissions through the public website.

## 9. Leaderboards

Route: `/leaderboards`

Create optional community leaderboards for:
- Most active players
- Weekly playtime
- Monthly playtime
- All-time playtime

Include rank, character name, avatar where authorized and total playtime.

Allow administrators to disable individual leaderboard categories.

Do not expose statistics that would encourage metagaming or reveal confidential in-game activities.

## 10. Patch Notes System

Route: `/patch-notes`

Build a complete versioned patch notes system.

Each patch note includes:
- Version number
- Title
- Cover image
- Author
- Publication date
- Deployment date
- Summary
- Detailed changelog

Update categories:
- New Features
- Improvements
- Bug Fixes
- Balancing
- Security
- Performance
- Removed Features

Deployment statuses:
- Draft
- Upcoming Update
- Scheduled
- Applied on Next Restart
- Successfully Deployed

Example:

**Version 1.0.1 — Stability & Security Update**

Bug Fixes:
- Fixed false-positive bans associated with vehicle changes.
- Improved anti-cheat detection accuracy.
- Resolved additional reported false-positive detection issues.

Deployment:
Changes will take effect on the next scheduled server restart.

Provide:
- Search
- Category filters
- Version history
- Individual patch notes pages
- Markdown or rich-text content editor
- Optional Discord announcement publishing

Do not mark an update as deployed unless confirmed by authorized staff or a verified deployment event.

## 11. Roleplay Rules

Route: `/rules`

Create a professional documentation-style rules page.

Desktop layout:
- Left sidebar for rule categories.
- Main content area for rules.
- Right sidebar for table of contents.

Mobile layout:
- Collapsible navigation.
- Searchable rules.
- Easy-to-read content.

Rule categories:
- General Rules
- Roleplay Guidelines
- Fail RP
- Metagaming
- Powergaming
- Random Deathmatch (RDM)
- Vehicle Deathmatch (VDM)
- New Life Rule (NLR)
- Fear RP
- Combat Logging
- Criminal Roleplay
- Gang & Family Rules
- Government Jobs
- Business Rules
- Safe Zone Rules
- Exploits & Cheating
- Punishments & Appeals

Each rule supports:
- Rule number
- Title
- Description
- Examples
- Exceptions
- Penalty information
- Last updated date

Additional features:
- Full-text search
- Direct links to individual rules
- Expandable examples
- Version history
- Updated rule indicators
- Printable rules
- Player acknowledgment of updated rules

Import official rules from the provided Prestigious Roleplay documentation once supplied.

Do not invent official punishments or present placeholder rules as approved policies.

## 12. Community Announcements

Route: `/announcements`

Support announcement categories:
- General
- Events
- Maintenance
- Server Updates
- Recruitment
- Important Notices

Features:
- Featured announcements
- Pinned announcements
- Scheduled publishing
- Cover images
- Announcement expiration
- Discord publishing
- Individual announcement pages

## 13. Staff & Streamer Directory

Routes:
- `/community/staff`
- `/community/streamers`

Staff directory:
- Avatar
- Display name
- Position
- Department
- Short description

Suggested staff departments:
- Management
- Development
- Administration
- Moderation
- Support

Official streamers:
- Streamer name
- Avatar
- Streaming platform
- Social links
- Live indicator when verified
- Featured streamer section

## 14. Jobs & Businesses

Route: `/city`

Create a public directory of available jobs and businesses.

Categories:
- Government
- Emergency Services
- Mechanics
- Restaurants
- Tattoo Shops
- Civilian Jobs
- Other Businesses

Each listing includes:
- Name
- Cover image
- Description
- Business category
- Recruitment status
- Public contact information
- Application instructions

Do not reveal hidden criminal locations or private roleplay information.

## 15. Donations & Community Support

Route: `/donations`

Create a professional donation catalog.

Suggested categories:
- Exclusive Vehicles
- Clothing
- Hair
- Accessories
- Properties
- Business Packages
- Community Support

Each package supports:
- Name
- Description
- Images
- Price in PHP
- Availability
- Limited slots
- Included benefits
- Terms and conditions

All monetization features must comply with applicable Cfx.re and Rockstar policies. Do not enable an external payment method for FiveM monetization where prohibited. Use the required authorized commerce provider where applicable.

### Donation Management

The website does not process payments. Public support packages link players to the exclusive donator Discord, where authorized staff coordinate the request.

- Configure one server-side donator Discord invite.
- Maintain private manual donation records for administrators and owners.
- Store optional manual references and acknowledgments.
- Prevent duplicate records through administrative review.
- Never collect card, bank, e-wallet, or payment credentials on the website.

Donation statuses:
- Pending Payment
- Paid
- Processing
- Fulfilled
- Failed
- Refunded
- Expired

## 16. Private Finance Dashboard

Route: `/admin/finance`

Build a private finance dashboard restricted to owners and authorized administrators.

Display:
- Total community contributions
- Total operating expenses
- Available community funds
- Monthly income
- Monthly expenses

Expense categories:
- Server Hosting
- Development
- Scripts & Resources
- Infrastructure
- Website & Services
- Community Events
- Other Expenses

Features:
- Monthly financial summaries
- Transaction history
- Income and expense charts
- Opening fund balance
- Exportable administrative reports

Do not expose donor information, financial totals, manual references, or expense records through public routes or APIs.

## 17. Support Center

Route: `/support`

Create a centralized support system.

Ticket categories:
- General Support
- Player Report
- Bug Report
- Ban Appeal
- Donation Concern
- Account Concern

Ticket features:
- Unique ticket ID
- Subject
- Description
- Screenshot attachments
- Private conversation
- Assigned staff member
- Priority
- Status
- Activity history

Statuses:
- Open
- In Progress
- Awaiting Response
- Resolved
- Closed

Allow optional Discord notifications for ticket updates.

## 18. Admin Management Dashboard

Route: `/admin`

Build a separate administrative dashboard with a clean sidebar layout.

The admin interface should prioritize usability and readability rather than using the cinematic homepage design.

### Dashboard Overview

Display:
- Total registered players
- Currently online players
- Active characters
- New registrations
- Open support tickets
- Pending transactions
- Monthly contributions
- Server health
- Recent administrative activity

### Sidebar Modules

**Overview**
- Dashboard
- Analytics

**Community Management**
- Players
- Characters
- Staff
- Streamers
- Jobs & Businesses

**Content Management**
- Announcements
- Patch Notes
- Roleplay Rules
- Events
- Media Library

**Financial Management**
- Donation Packages
- Payment Transactions
- Income
- Expenses
- Fund Transparency

**Support Management**
- Support Tickets
- Player Reports
- Ban Appeals

**System Management**
- FiveM Integration
- Discord Integration
- Payment Integration
- User Management
- Roles & Permissions
- Website Settings
- Audit Logs

### Content Editor

Allow authorized administrators to:
- Create
- Edit
- Delete
- Archive
- Publish
- Unpublish
- Schedule
- Preview

Support drafts, revision history and media uploads.

### Role-Based Access Control

Default roles:
- Super Administrator
- Management
- Developer
- Administrator
- Moderator
- Support Staff
- Finance Staff
- Content Manager
- Player

Use granular permissions enforced by the backend.

## 19. FiveM Server Integration

Build a dedicated lightweight FiveM resource named:

`pr_websync`

Framework compatibility:
- ESX
- oxmysql
- OneSync

The resource should securely communicate with the Laravel API.

Synchronization features:
- Server heartbeat
- Current player population
- Player connections and disconnections
- Character registration
- Character selection
- Player session duration
- Player playtime
- Server startup
- Graceful shutdown where possible
- Restart information where available

Suggested resource structure:

    pr_websync/
      fxmanifest.lua
      config.lua
      server/
        main.lua
        players.lua
        heartbeat.lua
        api.lua
      README.md

Requirements:
- Server-side execution for sensitive operations.
- Authenticated API requests.
- Signed requests with replay protection.
- Configurable synchronization intervals.
- Batched requests when possible.
- Retry logic and exponential backoff.
- Minimal impact on FiveM server performance.
- No blocking database operations.
- No sensitive identifiers sent to public endpoints.

Provide a documented mapping for the existing ESX database schema.

Prefer a read-only database connection where appropriate. Never expose the FiveM database directly to the public internet.

The website must remain accessible even when the FiveM server is offline.

## 20. Discord Integration

Integrate Discord OAuth2 for player authentication.

Support:
- Discord login
- Secure account linking
- Verified membership checks
- Configurable role synchronization
- Staff role mapping
- Patch notes announcements
- Maintenance notifications
- Support ticket notifications

Never expose Discord bot tokens, OAuth secrets or privileged credentials to the frontend.

Do not require unnecessary Administrator permissions for the Discord bot.

## 21. Database Architecture

Create properly indexed migrations and relationships for:

- users
- roles
- permissions
- player_profiles
- linked_accounts
- characters
- player_sessions
- server_instances
- server_status
- server_statistics
- announcements
- patch_notes
- patch_note_changes
- rule_categories
- rules
- rule_versions
- rule_acknowledgments
- staff_members
- streamers
- businesses
- donation_categories
- donation_packages
- transactions
- payment_webhooks
- fund_transactions
- support_tickets
- ticket_messages
- notifications
- media_files
- website_settings
- integration_settings
- audit_logs

Use foreign keys, appropriate indexes, pagination and database transactions.

Keep the website database separate from the live FiveM game database where possible.

## 22. Security Requirements

Implement:
- Secure authentication
- Role-based authorization
- API rate limiting
- CSRF protection where applicable
- XSS prevention
- SQL injection prevention
- Secure HTTP headers
- Input validation
- Webhook signature verification
- Audit logging
- Encrypted integration credentials
- Secure session management
- File upload validation
- Administrator two-factor authentication
- Backup and recovery procedures

Never expose:
- FiveM license keys
- Discord bot tokens
- Database credentials
- Payment gateway secret keys
- Internal server IP addresses
- Player private identifiers

Do not store credentials directly in source code.

## 23. Performance & SEO

Optimize for:
- Fast initial page load
- Mobile performance
- Responsive image sizes
- Lazy loading
- Server-side rendering where useful
- Static generation for public documentation where appropriate
- Redis caching
- Efficient database queries
- Accessible navigation
- Skeleton loading states
- Search engine indexing

Provide:
- SEO metadata
- Open Graph images
- Social sharing previews
- Sitemap
- robots.txt
- Custom 404 and 500 pages
- Favicon using the official logo

Live server status should update efficiently without continuously refreshing the entire page.

## 24. Project Structure

Use a maintainable monorepo structure:

    prestigious-city/
      apps/
        web/
        api/
      integrations/
        pr_websync/
        discord-bot/
      packages/
        shared/
      infrastructure/
      docs/
      README.md
      .env.example
      docker-compose.yml

Maintain clear separation between frontend, backend, game integration and infrastructure.

## 25. Environment & Deployment

Support production deployment using:
- Vercel or a self-hosted Next.js deployment
- Ubuntu VPS for Laravel API
- MySQL or MariaDB
- Redis
- Caddy or Nginx
- Cloudflare
- HTTPS

Provide:
- Complete environment variable examples
- Database migration instructions
- Initial administrator creation
- Queue worker configuration
- Scheduler configuration
- FiveM resource installation instructions
- Discord application setup
- Production deployment documentation
- Backup instructions

Do not include actual credentials in example configurations.

## 26. Development Phases

Phase 1:
- Design system
- Responsive homepage
- Navigation
- Footer
- Public page layouts

Phase 2:
- Laravel backend
- Database architecture
- Authentication
- Admin dashboard
- Content management

Phase 3:
- FiveM resource
- Live server status
- Player synchronization
- Server analytics
- Player dashboard

Phase 4:
- Discord integration
- Support tickets
- Staff directory
- Streamer directory

Phase 5:
- Approved monetization integration
- Payment management
- Financial transparency

Phase 6:
- Security testing
- Performance optimization
- Responsive testing
- Deployment documentation

## 27. Final Development Instructions

First, carefully analyze the attached website mockup and branding assets.

Recreate the visual design as closely as possible while improving spacing, typography, responsiveness and overall usability.

Build actual working functionality, not just static interfaces.

Do not create fake buttons, nonfunctional navigation, hardcoded production statistics or simulated payment confirmations.

Use clearly identified demonstration data during development until the real FiveM server is connected.

All administrative modules must perform actual authorized database operations.

Maintain consistent design across every page.

Include meaningful loading states, empty states, error handling and offline states.

Run frontend linting, TypeScript checks, production builds and backend automated tests.

Deliver a complete, maintainable and production-ready website with clear installation and deployment documentation.

The final result must feel like the official platform of a professionally managed FiveM roleplay community.

**PRESTIGIOUS CITY REBORN**

Your Story. Your City. Your Legacy.
