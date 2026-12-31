# AI Log

## Milestone 1

### Tools and tasks
- **Tool/model:** VS Code Copilot, Frontend mode (model not specified)
- **Task:** Create the CVer introduction page in `frontend/index.html`.
- **Main prompt:** “Make index.html the page that will serve as the intro to what was built. Grant the user the chance to see what the web app is all about and give them the opportunity to log in or sign up in a navbar up top. Follow the style we used so far, dont edit anything outside of your scope in terms of files and folders.”
- **Generated:** An introductory page with a login/sign-up navbar, an overview of CVer, and sections describing CV creation, templates, and community sharing.
- **Kept/changed:** The page was used, and CSS layout, the doctype, images, and element positioning were manually corrected and tuned.

### Where the AI was wrong
- The AI provided poor CSS architecture with overlapping elements and omitted the `<!DOCTYPE html>` declaration, which could affect layout across different screen sizes. These issues were noticed and fixed manually; images and element positioning were also corrected and tuned.

### Tools and tasks
- **Tool/model:** VS Code Copilot, Frontend mode (model not specified)
- **Task:** Create a profile page in `frontend/views/profile.html` matching the login-page style.
- **Main prompt:** “do you remember the style you picked for the login? Do the same for the profile. Generate a profile page that will have the users:
  - username
  - profile picture
  - a frame that is basically a ring around the profile picture
  - a biography section like what one sees on social media

  give the profile sections that lead nowhere for now but create those buttons/sections that will lead to all the CVs the person created and posted, the number of CVs beside that same button
  a section thats labeled ‘expertise’

  give the profile the regular ‘following’ ‘followers’ below the profile picture but above the biography

  also add nav links above the profile that lead to profile settings and the other html files that you are allowed to see within the fronted folder. Dont edit the other folders, just work within the profile.html file and use appropriate CSS”
- **Generated:** The profile page layout and its visual styling.
- **Kept/changed:** The page was kept, while the profile picture, biography, follower count, banner picture, and other minor aesthetic details were manually changed.

### Where the AI was wrong
- The AI imported the image improperly and created incorrect file paths, including unexpected numbers and paths. The issue was noticed from those paths and fixed manually; the profile picture and other page details were also adjusted by hand.

### Tools and tasks
- **Tool/model:** VS Code Copilot, Frontend mode (model not specified)
- **Task:** Refactor the frontend project from a multi-page application (MPA) into a single-page application (SPA).
- **Main prompt:** “refactor my project to be a SPA since we now have a MPA. dont make any excessive changes to the point it would cause damage. work exclusively in the frontend and make necessary changes without going beyond what you were told”
- **Generated:** Most of the frontend code was overridden to support the SPA.
- **Kept/changed:** Everything was kept..

### Tools and tasks
- **Tool/model:** Frontend Copilot / Frontend Copilot
- **Task:** Convert the application to a hash-based full SPA with dynamic view loading and add a CV Maker view with live preview, photo upload, language selection, date dropdowns, education and hobbies fields, download/post actions, colour controls, sticker placeholder, skeleton loading, and reactive interactions.
- **Main prompt:** “Convert the site to a full SPA by keeping frontend/index.html as a persistent shell and dynamically loading one view at a time from frontend/views/... Turn the app into a full-fledged SPA...”
- **Generated:** SPA routing and skeleton styles, the CV Maker view and scripts/styles, navigation updates, route leave confirmation, local demo CV posting, and global hover/click motion.
- **Kept/changed:** The student kept the implementation and plans to tweak button reactiveness and manually add stickers to the predefined panel.

### Where the AI was wrong
- No noticeable mistakes reported.

## Milestone 4

### Tools and tasks
- **Tool/model:** Copilot SDK using GPT-5
- **Task:** Implement and complete the Milestone 4 authentication, authorization, middleware, logging, connected frontend, and GitHub integration workflow.
- **Main prompt:** “Milestone 4: Authentication, Authorization, Middleware, Logging and Connected Frontend. Users must register/login with hashed passwords and JWT authentication; role-based middleware must restrict admin and member access; logging/error middleware must be included; and the frontend must use AJAX, JWT authorization, role-specific UI, 401/403 handling, and an external API.”
- **Generated:** Backend JWT authentication, database-backed role checks, reusable middleware, logging, GitHub OAuth and Public API integration, Arbeitnow removal, frontend JWT storage and Bearer headers, signup/login workflows, protected route guards, 401/403 handling, dynamic data calls, and admin CRUD UI.
- **Kept/changed:** Arbeitnow was removed and replaced with GitHub's API. Google login UI was replaced with GitHub login. GitHub credentials and config were kept outside source control.

### Where the AI was wrong
- No issues were reported by the student for this task.

## Finishing pass

- **Tool/model:** Claude
- **Task:** Finish what the previous Copilot run left incomplete.
- **Changed:** Fixed the profile page crash (`getElementByById`); added the message thread on the Friends page; the seed script now reads an ignored password file and refuses to overwrite other accounts; `database/` is blocked from web access.
- **Tested:** On a temporary SQLite copy, not on MariaDB.
