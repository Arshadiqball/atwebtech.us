# Pinterest Standard access request

App: **AT WEB TECH US** (app ID 1623433), currently on Trial access. Trial apps can't create Pins on live accounts, so Pins scheduled in atwebtech fail until Standard access is granted.

| Field | Answer |
|---|---|
| App name | AT WEB TECH US |
| Company name | AT WEB TECH US LLC |
| Company website | https://atwebtech.us |
| Privacy policy | https://atwebtech.us/privacy |
| Use cases | Pin creation & scheduling |
| Audience | Businesses, Creators |

**App purpose (What will your app do?)**

atwebtech is a social media scheduling tool for small businesses and creators. A user connects their Pinterest account with Pinterest sign-in (OAuth), writes a Pin in atwebtech (photo, title and description), and picks a date and time. At that time atwebtech creates the Pin on the user's board through the v5 API (POST /v5/pins). The same post can also go to their other connected networks. atwebtech reads the user's boards to choose one to pin to, and their account name and picture to show which account is connected. It only creates Pins the user wrote or approved, never posts on its own, and the user can disconnect at any time. Scopes: user_accounts:read, boards:read, pins:read, pins:write.

**Video demo (under 2 minutes, .mp4)**

1. Sign in at atwebtech.us and open Channels.
2. Click Pinterest. The Pinterest "Authorize app" screen shows the requested permissions; click Give access.
3. Back in atwebtech, confirm the account and finish the connection. The Pinterest account appears under Connected.
4. Click New Post, choose the Pinterest account, attach a photo, and add a title and description.
5. Pick a date and time and click Schedule Post. The Pin appears in the queue.
6. Optional: show the Pin published in Pinterest's sandbox, or explain that publishing goes live once Standard access is granted.
