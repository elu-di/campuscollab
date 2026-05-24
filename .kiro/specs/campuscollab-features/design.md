# Design Document: CampusCollab Features (9 New Features)

## Overview

This document covers the high-level architecture and low-level technical design for nine new features added to the CampusCollab PHP 8 OOP MVC application. The app uses a front-controller router (`public/index.php`), PDO-based models extending `Model`, controllers extending `Controller`, and Bootstrap 5 views. All new features follow the same conventions: new controllers in `controllers/`, new models in `models/`, new views in `views/`, and migration SQL appended to `setup/`.

The nine features are:
1. User Profile Page
2. Project Search & Filter
3. Application Status Tracking (My Applications)
4. Project Status Management
5. Skill-Based Recommendations
6. In-App Notifications
7. In-App Messaging
8. Faculty/Advisor Dashboard
9. Project Showcase Page (enhanced)

---

## Architecture

```mermaid
graph TD
    Browser -->|HTTP| Router[public/index.php]
    Router --> AuthController
    Router --> ProjectController
    Router --> CollabController
    Router --> HomeController
    Router --> ProfileController:::new
    Router --> NotificationController:::new
    Router --> MessageController:::new
    Router --> FacultyController:::new

    ProfileController --> UserModel[User Model]
    ProfileController --> SkillModel[Skill Model:::new]
    ProjectController --> ProjectModel[Project Model]
    CollabController --> CollabModel[Collaboration Model]
    NotificationController --> NotificationModel[Notification Model:::new]
    MessageController --> MessageModel[Message Model:::new]
    FacultyController --> ProjectModel

    UserModel --> DB[(MySQL campus_collab)]
    ProjectModel --> DB
    CollabModel --> DB
    NotificationModel --> DB
    MessageModel --> DB
    SkillModel --> DB

    classDef new fill:#1a4a3a,stroke:#4fd1c5
```


## Database Migration SQL

New tables required by the new features. Existing tables (`users`, `projects`, `applications`, `skills`, `user_skills`, `project_skills`, `project_milestones`, `project_advisor_feedback`) are unchanged except for the `role` column added to `users`.

```sql
-- Migration: campuscollab-features

USE campus_collab;

-- Feature 6: In-App Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,          -- 'application_received', 'status_changed', 'message_received'
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    link VARCHAR(255) DEFAULT NULL,     -- optional deep-link URL fragment
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Feature 7: In-App Messaging
CREATE TABLE IF NOT EXISTS message_threads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    owner_id INT NOT NULL,              -- project owner
    collaborator_id INT NOT NULL,       -- accepted applicant
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_thread (project_id, owner_id, collaborator_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (collaborator_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    sender_id INT NOT NULL,
    body TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Feature 8: Faculty role column on users
ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('student','faculty') DEFAULT 'student';
```


---

## Feature 1: User Profile Page

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant ProfileController
    participant UserModel
    participant SkillModel
    participant DB

    Browser->>ProfileController: GET /profile/view/{id}
    ProfileController->>UserModel: getUserById(id)
    UserModel->>DB: SELECT users + user_skills + skills
    DB-->>UserModel: user row + skills array
    ProfileController->>ProjectModel: getProjectsByUser(id)
    DB-->>ProjectModel: projects array
    ProfileController->>Browser: view('profile/view', data)

    Browser->>ProfileController: POST /profile/edit
    ProfileController->>ProfileController: validateCsrfToken()
    ProfileController->>UserModel: updateProfile(id, data)
    UserModel->>DB: UPDATE users SET bio, university, avatar
    ProfileController->>SkillModel: syncUserSkills(id, skill_ids)
    SkillModel->>DB: DELETE + INSERT user_skills
    ProfileController->>Browser: redirect profile/view/{id}
```

### Components and Interfaces

**ProfileController** (`controllers/ProfileController.php`)

```php
class ProfileController extends Controller {
    public function view(int $userId): void;   // public profile view
    public function edit(): void;              // GET: show form, POST: save changes
    public function uploadAvatar(): void;      // POST: handle avatar file upload
}
```

**User Model additions** (`models/User.php`)

```php
public function getFullProfile(int $id): object|false;
// SELECT u.*, GROUP_CONCAT(s.name) AS skill_names FROM users u
// LEFT JOIN user_skills us ON u.id = us.user_id
// LEFT JOIN skills s ON us.skill_id = s.id WHERE u.id = ?

public function updateProfile(int $id, string $bio, string $university, string $avatar): bool;
// UPDATE users SET bio=?, university=?, avatar=? WHERE id=?
```

**Skill Model** (`models/Skill.php`) — new file

```php
class Skill extends Model {
    public function getAll(): array;
    // SELECT id, name FROM skills ORDER BY name

    public function getUserSkills(int $userId): array;
    // SELECT skill_id FROM user_skills WHERE user_id = ?

    public function syncUserSkills(int $userId, array $skillIds): bool;
    // DELETE FROM user_skills WHERE user_id = ?
    // INSERT INTO user_skills (user_id, skill_id) VALUES (?, ?) for each id
}
```

### Data Models

```php
// users table (existing + already has bio, university, avatar columns)
// No schema change needed for Feature 1

// Avatar upload: stored in public/assets/uploads/avatars/{user_id}.{ext}
// Allowed types: jpg, jpeg, png, gif — max 2MB
// Default: 'default_avatar.png'
```

### Key Functions with Formal Specifications

**ProfileController::edit() — POST path**

Preconditions:
- `$_SESSION['user_id']` is set (user is authenticated)
- CSRF token is valid
- `$_POST['bio']` is a string (may be empty)
- `$_POST['university']` is a string (may be empty)
- `$_POST['skills']` is an array of integer skill IDs (may be empty)

Postconditions:
- `users` row for `$_SESSION['user_id']` has updated `bio`, `university`
- `user_skills` rows for this user reflect exactly the submitted `skill_ids`
- If avatar file uploaded and valid: `avatar` column updated, file saved to disk
- Redirect to `profile/view/{id}` on success

Loop invariant (skill sync):
- After each INSERT, all previously inserted skill rows remain valid

**User::getFullProfile()**

Preconditions: `$id > 0`

Postconditions:
- Returns stdClass with fields: `id`, `full_name`, `email`, `bio`, `university`, `avatar`, `created_at`, `skill_names` (comma-separated or null)
- Returns `false` if no user found


### Views

- `views/profile/view.php` — public profile: avatar, name, university, bio, skill badges, projects list
- `views/profile/edit.php` — edit form: bio textarea, university input, skill checkboxes, avatar upload

### Error Handling

| Scenario | Response |
|---|---|
| Profile ID not found | Redirect to `project/index` |
| Avatar MIME type invalid | Re-render form with error message |
| Avatar > 2MB | Re-render form with error message |
| Unauthorized edit attempt | Redirect to `auth/login` |

---

## Feature 2: Project Search & Filter

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant ProjectController
    participant ProjectModel
    participant DB

    Browser->>ProjectController: GET /project/index?q=AI&category=Tech&status=Open
    ProjectController->>ProjectModel: search(q, category, status)
    ProjectModel->>DB: SELECT ... WHERE title LIKE ? AND category=? AND status=?
    DB-->>ProjectModel: filtered projects array
    ProjectController->>Browser: view('projects/explore', data)
```

### Components and Interfaces

**ProjectController::index() — updated**

```php
public function index(): void;
// Reads $_GET['q'], $_GET['category'], $_GET['status']
// Passes filters to ProjectModel::search()
// Passes filter values back to view for form persistence
```

**Project Model addition**

```php
public function search(string $q, string $category, string $status): array;
// Builds parameterized WHERE clause dynamically
// q       → title LIKE '%?%' OR description LIKE '%?%'
// category → category = ?  (skipped if empty)
// status   → status = ?    (skipped if empty)
// Always JOINs users for owner_name
// ORDER BY created_at DESC
```

### Key Functions with Formal Specifications

**Project::search()**

Preconditions:
- `$q` is a string (may be empty — returns all)
- `$category` is one of: `''`, `'Tech'`, `'Design'`, `'Business'`, `'Science'`, `'Arts'`, `'Other'`
- `$status` is one of: `''`, `'Open'`, `'Closed'`, `'Completed'`

Postconditions:
- Returns array of stdClass project rows matching ALL non-empty filters
- Empty `$q` with empty `$category` and empty `$status` returns same result as `getAll()`
- SQL uses bound parameters — no string interpolation of user input

### Views

- `views/projects/explore.php` — updated to include search bar + category dropdown + status dropdown above the project grid; form uses GET method; filter values pre-filled from `$data`

### Error Handling

| Scenario | Response |
|---|---|
| No results | Show "No projects match your search" message |
| Invalid category/status value | Silently ignored (treated as empty filter) |

---

## Feature 3: Application Status Tracking (My Applications)

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant CollabController
    participant CollabModel
    participant DB

    Browser->>CollabController: GET /collab/myApplications
    CollabController->>CollabModel: getMyApplications(user_id)
    CollabModel->>DB: SELECT a.*, p.title FROM applications a JOIN projects p
    DB-->>CollabModel: applications array
    CollabController->>Browser: view('projects/my_applications', data)
```

### Components and Interfaces

**CollabController addition**

```php
public function myApplications(): void;
// Auth guard: redirect to auth/login if not logged in
// Calls CollabModel::getMyApplications($_SESSION['user_id'])
// Renders view('projects/my_applications', ['applications' => $apps])
```

**Collaboration Model — getMyApplications() already exists**, returns:
- `id`, `project_id`, `project_title`, `message`, `status`, `created_at`

### Views

- `views/projects/my_applications.php` — table/card list of applications with:
  - Project title (linked to `project/detail/{id}`)
  - Application message excerpt
  - Status badge: Pending (yellow), Accepted (green), Rejected (red)
  - Applied date

### Key Functions with Formal Specifications

**CollabController::myApplications()**

Preconditions: `$_SESSION['user_id']` is set

Postconditions:
- View receives array of all applications by this user, ordered by `created_at DESC`
- Each row includes `project_title` and `status`

---

## Feature 4: Project Status Management

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant ProjectController
    participant ProjectModel
    participant DB

    Browser->>ProjectController: POST /project/updateStatus/{id}
    ProjectController->>ProjectController: auth guard + ownership check
    ProjectController->>ProjectController: validateCsrfToken()
    ProjectController->>ProjectModel: updateStatus(id, status)
    ProjectModel->>DB: UPDATE projects SET status=? WHERE id=?
    ProjectController->>Browser: redirect project/dashboard
```

### Components and Interfaces

**ProjectController addition**

```php
public function updateStatus(int $id): void;
// POST only
// Auth guard + ownership check (project->owner_id == $_SESSION['user_id'])
// Whitelist: ['Open', 'Closed', 'Completed']
// Calls ProjectModel::updateStatus(id, status)
// Redirect to project/dashboard
```

**Project Model addition**

```php
public function updateStatus(int $id, string $status): bool;
// UPDATE projects SET status = ? WHERE id = ?
// Only called after whitelist validation in controller
```

### Views

- `views/projects/dashboard.php` — updated: each project card shows current status badge + a `<select>` dropdown (Open/Closed/Completed) inside a small POST form with CSRF token

### Key Functions with Formal Specifications

**ProjectController::updateStatus()**

Preconditions:
- `$_SESSION['user_id']` is set
- `$_POST['status']` ∈ `{'Open', 'Closed', 'Completed'}`
- Project with `$id` exists and `owner_id == $_SESSION['user_id']`
- CSRF token valid

Postconditions:
- `projects.status` for `$id` equals submitted value
- Redirect to dashboard


---

## Feature 5: Skill-Based Recommendations

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant ProjectController
    participant ProjectModel
    participant DB

    Browser->>ProjectController: GET /project/dashboard
    ProjectController->>ProjectModel: getRecommendedProjects(user_id)
    ProjectModel->>DB: SELECT DISTINCT p.* JOIN project_skills ps JOIN user_skills us
    DB-->>ProjectModel: recommended projects (max 6)
    ProjectController->>Browser: view('projects/dashboard', {projects, recommended})
```

### Components and Interfaces

**ProjectModel::getRecommendedProjects()** — already exists in codebase:

```php
public function getRecommendedProjects(int $userId): array;
// SELECT DISTINCT p.*, u.full_name AS owner_name
// FROM projects p
// JOIN users u ON p.owner_id = u.id
// JOIN project_skills ps ON p.id = ps.project_id
// JOIN user_skills us ON ps.skill_id = us.skill_id
// WHERE us.user_id = ? AND p.owner_id != ? AND p.status = 'Open'
// LIMIT 6
```

**ProjectController::dashboard() — updated**

```php
public function dashboard(): void;
// Existing: getProjectsByUser()
// New: also calls getRecommendedProjects($_SESSION['user_id'])
// Passes both arrays to view
```

### Views

- `views/projects/dashboard.php` — updated: new "Recommended for You" section below owned projects, showing up to 6 skill-matched open projects as cards with "View Project" links. Hidden if user has no skills set.

### Key Functions with Formal Specifications

**ProjectModel::getRecommendedProjects()**

Preconditions: `$userId > 0`

Postconditions:
- Returns at most 6 distinct open projects
- Each returned project has at least one `project_skills` entry matching a `user_skills` entry for `$userId`
- Excludes projects owned by `$userId`
- Returns empty array if user has no skills

---

## Feature 6: In-App Notifications

### Architecture

```mermaid
sequenceDiagram
    participant CollabController
    participant NotificationModel
    participant DB
    participant Browser
    participant NotificationController

    CollabController->>NotificationModel: create(owner_id, 'application_received', msg, link)
    NotificationModel->>DB: INSERT INTO notifications

    CollabController->>NotificationModel: create(applicant_id, 'status_changed', msg, link)
    NotificationModel->>DB: INSERT INTO notifications

    Browser->>NotificationController: GET /notification/index
    NotificationController->>NotificationModel: getForUser(user_id)
    DB-->>NotificationController: notifications array
    NotificationController->>Browser: view('notifications/index', data)

    Browser->>NotificationController: POST /notification/markRead/{id}
    NotificationController->>NotificationModel: markRead(id, user_id)
    NotificationModel->>DB: UPDATE notifications SET is_read=1
```

### Components and Interfaces

**NotificationController** (`controllers/NotificationController.php`) — new

```php
class NotificationController extends Controller {
    public function index(): void;
    // Auth guard; loads all notifications for user; marks page-viewed ones as read
    // view('notifications/index', ['notifications' => $list])

    public function markRead(int $id): void;
    // POST; auth guard; ownership check; NotificationModel::markRead(id, user_id)
    // redirect back to notification/index

    public function markAllRead(): void;
    // POST; auth guard; NotificationModel::markAllRead(user_id)
    // redirect back to notification/index
}
```

**NotificationModel** (`models/Notification.php`) — new

```php
class Notification extends Model {
    public function create(int $userId, string $type, string $message, ?string $link = null): bool;
    // INSERT INTO notifications (user_id, type, message, link)

    public function getForUser(int $userId): array;
    // SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC

    public function getUnreadCount(int $userId): int;
    // SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0

    public function markRead(int $id, int $userId): bool;
    // UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?

    public function markAllRead(int $userId): bool;
    // UPDATE notifications SET is_read = 1 WHERE user_id = ?
}
```

### Notification Trigger Points

| Event | Triggered in | Recipient | Type |
|---|---|---|---|
| User applies to project | `CollabController::apply()` | Project owner | `application_received` |
| Owner accepts/rejects application | `CollabController::update_status()` | Applicant | `status_changed` |
| New message received | `MessageController::send()` | Thread other party | `message_received` |

### Views

- `views/layout/header.php` — updated: notification bell icon in nav with unread count badge (loaded via `NotificationModel::getUnreadCount()` injected by a shared helper or base controller method)
- `views/notifications/index.php` — list of notifications with read/unread styling, "Mark all read" button, timestamps

### Key Functions with Formal Specifications

**NotificationModel::create()**

Preconditions: `$userId > 0`, `$type` is non-empty string, `$message` is non-empty string

Postconditions:
- New row in `notifications` with `is_read = 0`
- Returns `true` on success

**Header unread count:**

Preconditions: `$_SESSION['user_id']` is set

Postconditions:
- Badge shows integer ≥ 0
- Badge hidden (or shows 0) when count is 0


---

## Feature 7: In-App Messaging

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant MessageController
    participant MessageModel
    participant NotificationModel
    participant DB

    Browser->>MessageController: GET /message/inbox
    MessageController->>MessageModel: getThreadsForUser(user_id)
    DB-->>MessageController: threads with last message preview
    MessageController->>Browser: view('messages/inbox', data)

    Browser->>MessageController: GET /message/thread/{threadId}
    MessageController->>MessageModel: getThread(threadId, user_id)
    MessageController->>MessageModel: getMessages(threadId)
    MessageController->>MessageModel: markThreadRead(threadId, user_id)
    DB-->>MessageController: messages array
    MessageController->>Browser: view('messages/thread', data)

    Browser->>MessageController: POST /message/send/{threadId}
    MessageController->>MessageController: validateCsrfToken()
    MessageController->>MessageModel: sendMessage(threadId, sender_id, body)
    MessageModel->>DB: INSERT INTO messages
    MessageController->>NotificationModel: create(recipient_id, 'message_received', ...)
    MessageController->>Browser: redirect message/thread/{threadId}

    Browser->>MessageController: POST /message/startThread
    MessageController->>MessageModel: findOrCreateThread(project_id, owner_id, collaborator_id)
    MessageModel->>DB: INSERT IGNORE INTO message_threads
    MessageController->>Browser: redirect message/thread/{threadId}
```

### Components and Interfaces

**MessageController** (`controllers/MessageController.php`) — new

```php
class MessageController extends Controller {
    public function inbox(): void;
    // Auth guard; loads all threads for user; view('messages/inbox')

    public function thread(int $threadId): void;
    // Auth guard; membership check (user must be owner or collaborator)
    // Loads messages; marks unread as read; view('messages/thread')

    public function send(int $threadId): void;
    // POST; auth guard; membership check; CSRF; sends message; triggers notification

    public function startThread(): void;
    // POST; auth guard; CSRF
    // Only allowed if applicant has Accepted application for the project
    // findOrCreateThread(project_id, owner_id, collaborator_id)
    // redirect to thread
}
```

**MessageModel** (`models/Message.php`) — new

```php
class Message extends Model {
    public function findOrCreateThread(int $projectId, int $ownerId, int $collaboratorId): int;
    // INSERT IGNORE INTO message_threads; return thread id

    public function getThread(int $threadId): object|false;
    // SELECT * FROM message_threads WHERE id = ?

    public function getThreadsForUser(int $userId): array;
    // SELECT mt.*, p.title AS project_title,
    //   (SELECT body FROM messages WHERE thread_id=mt.id ORDER BY created_at DESC LIMIT 1) AS last_message,
    //   (SELECT COUNT(*) FROM messages WHERE thread_id=mt.id AND sender_id != ? AND is_read=0) AS unread_count
    // FROM message_threads mt JOIN projects p ON mt.project_id = p.id
    // WHERE mt.owner_id = ? OR mt.collaborator_id = ?

    public function getMessages(int $threadId): array;
    // SELECT m.*, u.full_name AS sender_name FROM messages m
    // JOIN users u ON m.sender_id = u.id
    // WHERE m.thread_id = ? ORDER BY m.created_at ASC

    public function sendMessage(int $threadId, int $senderId, string $body): bool;
    // INSERT INTO messages (thread_id, sender_id, body)

    public function markThreadRead(int $threadId, int $userId): bool;
    // UPDATE messages SET is_read=1 WHERE thread_id=? AND sender_id != ?
}
```

### Access Control

- Only project owner and accepted collaborator can participate in a thread
- `startThread` POST validates that an `Accepted` application exists for the given `project_id` + `collaborator_id`
- Thread membership check in `thread()` and `send()`: `$thread->owner_id == $userId || $thread->collaborator_id == $userId`

### Views

- `views/messages/inbox.php` — list of threads: project title, other party name, last message preview, unread badge
- `views/messages/thread.php` — chat-style message list (sender name, body, timestamp), reply form at bottom

### Key Functions with Formal Specifications

**MessageModel::sendMessage()**

Preconditions:
- `$threadId` references existing thread
- `$senderId` is owner or collaborator of that thread
- `$body` is non-empty string after trim

Postconditions:
- New row in `messages` with `is_read = 0`
- Notification created for the other party

**MessageModel::findOrCreateThread()**

Preconditions: `$projectId`, `$ownerId`, `$collaboratorId` are all > 0

Postconditions:
- Exactly one thread row exists for the (project_id, owner_id, collaborator_id) triple (UNIQUE constraint enforced)
- Returns the thread `id`


---

## Feature 8: Faculty/Advisor Dashboard

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant FacultyController
    participant ProjectModel
    participant DB

    Browser->>FacultyController: GET /faculty/dashboard
    FacultyController->>FacultyController: role guard (role == 'faculty')
    FacultyController->>ProjectModel: getAllWithMilestones()
    DB-->>FacultyController: projects + milestones + feedback
    FacultyController->>Browser: view('faculty/dashboard', data)

    Browser->>FacultyController: POST /faculty/verifyMilestone
    FacultyController->>FacultyController: role guard + CSRF
    FacultyController->>ProjectModel: doVerifyMilestone(milestoneId, advisorId)
    DB-->>FacultyController: success
    FacultyController->>Browser: redirect faculty/dashboard

    Browser->>FacultyController: POST /faculty/addFeedback
    FacultyController->>FacultyController: role guard + CSRF
    FacultyController->>ProjectModel: doAddFeedback(projectId, advisorId, text)
    DB-->>FacultyController: success
    FacultyController->>Browser: redirect faculty/dashboard
```

### Components and Interfaces

**FacultyController** (`controllers/FacultyController.php`) — new

```php
class FacultyController extends Controller {
    private function requireFaculty(): void;
    // if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'faculty') redirect auth/login

    public function dashboard(): void;
    // requireFaculty(); load all projects with milestones and feedback
    // view('faculty/dashboard', data)

    public function verifyMilestone(): void;
    // POST; requireFaculty(); validateCsrfToken()
    // ProjectModel::doVerifyMilestone(milestone_id, user_id)
    // redirect faculty/dashboard

    public function addFeedback(): void;
    // POST; requireFaculty(); validateCsrfToken()
    // ProjectModel::doAddFeedback(project_id, user_id, feedback_text)
    // redirect faculty/dashboard
}
```

**Project Model additions**

```php
public function getAllWithMilestones(): array;
// SELECT p.*, u.full_name AS owner_name FROM projects p JOIN users u ON p.owner_id = u.id
// For each project: sub-query or separate call for milestones and advisor_feedback

public function getMilestonesForProject(int $projectId): array;
// SELECT * FROM project_milestones WHERE project_id = ? ORDER BY target_date ASC

public function getFeedbackForProject(int $projectId): array;
// SELECT paf.*, u.full_name AS advisor_name FROM project_advisor_feedback paf
// JOIN users u ON paf.advisor_id = u.id WHERE paf.project_id = ? ORDER BY created_at DESC
```

### Role Assignment

- `users.role` column (ENUM `'student'`, `'faculty'`, default `'student'`) added via migration
- Faculty role assigned manually via DB or a future admin panel (out of scope for this spec)
- `$_SESSION['user_role']` set at login: `$_SESSION['user_role'] = $user->role`
- `AuthController::login()` updated to set `$_SESSION['user_role']`

### Views

- `views/faculty/dashboard.php` — accordion or tabbed list of all projects; each project shows:
  - Project title, owner, status
  - Milestone list with verify buttons (for unverified) or "Endorsed" badge
  - Feedback history + add feedback form
  - CSRF tokens on all forms

### Key Functions with Formal Specifications

**FacultyController::verifyMilestone()**

Preconditions:
- `$_SESSION['user_role'] === 'faculty'`
- `$_POST['milestone_id']` is a positive integer referencing an existing milestone
- CSRF token valid

Postconditions:
- `project_milestones.is_verified = 1`, `verified_by = advisor_id`, `verified_at = NOW()`
- Idempotent: re-verifying an already-verified milestone is a no-op (UPDATE with same values)

**FacultyController::addFeedback()**

Preconditions:
- `$_SESSION['user_role'] === 'faculty'`
- `$_POST['feedback_text']` is non-empty after trim
- `$_POST['project_id']` references existing project
- CSRF token valid

Postconditions:
- New row in `project_advisor_feedback`

---

## Feature 9: Project Showcase Page (Enhanced)

### Architecture

```mermaid
sequenceDiagram
    participant Browser
    participant ProjectController
    participant ProjectModel
    participant DB

    Browser->>ProjectController: GET /project/showPublic/{id}
    ProjectController->>ProjectModel: getProjectById(id)
    ProjectController->>ProjectModel: getProjectMembers(id)
    ProjectController->>ProjectModel: getMilestonesForProject(id)
    ProjectController->>ProjectModel: getFeedbackForProject(id)
    DB-->>ProjectController: all data
    ProjectController->>Browser: view('projects/public_showcase', data)
```

### Components and Interfaces

**ProjectController::showPublic() — updated**

```php
public function showPublic(int $projectId): void;
// No auth required (public page)
// Loads: project, members (accepted applicants), milestones, advisor feedback
// Passes all to view as $data array
// view('projects/public_showcase', data)
```

The existing `public_showcase.php` view uses array access (`$project['title']`) but the model returns objects. The view will be updated to use object access (`$data['project']->title`) consistent with the rest of the app.

### Views

- `views/projects/public_showcase.php` — fully refactored to:
  - Use `$data['project']->field` (object access, consistent with MVC pattern)
  - Use `APPROOT` layout header/footer (consistent with other views)
  - Show: project title, description, embed pitch deck, team roster, milestone timeline, faculty feedback
  - No login required — no session-dependent faculty forms on this page (faculty actions moved to `FacultyController`)
  - "Join This Initiative" button links to `URLROOT . '/auth/register'` using the constant

### Key Functions with Formal Specifications

**ProjectController::showPublic()**

Preconditions: `$projectId > 0`

Postconditions:
- If project not found: redirect to `project/index`
- View receives: `project` (object), `members` (array), `milestones` (array), `advisorNotes` (array)
- No authentication required — page is fully public


---

## Cross-Cutting Concerns

### Navigation Updates (`views/layout/header.php`)

The header needs updates for all new features:

```php
// Authenticated nav additions:
// - "My Applications" → /collab/myApplications
// - "Messages" → /message/inbox  (with unread badge)
// - "Notifications" bell icon → /notification/index  (with unread count badge)
// - "My Profile" → /profile/view/{user_id}
// - "Faculty Dashboard" → /faculty/dashboard  (only if user_role === 'faculty')

// Unread counts loaded via NotificationModel and MessageModel
// Injected into header via a shared helper loaded in index.php after session start
```

### Shared Header Data Helper

To avoid duplicating model instantiation in every controller, a lightweight helper loads notification/message counts once per request:

```php
// includes/nav_counts.php
// Loaded in public/index.php after session_start() and before controller dispatch
// Sets: $GLOBALS['nav_unread_notifications'], $GLOBALS['nav_unread_messages']
// Only runs if $_SESSION['user_id'] is set
```

### CSRF Protection

All POST forms in new features include:
```php
<input type="hidden" name="csrf_token" value="<?php echo $data['csrf_token']; ?>">
```
All POST controller actions call `$this->validateCsrfToken()` before processing.

### Input Sanitization

- All user-supplied strings: `trim()` + `htmlspecialchars()` at output
- Integer IDs: `(int)` cast before use in queries
- File uploads: MIME type check via `finfo_file()`, extension whitelist, size limit
- No raw string interpolation in SQL — all queries use PDO prepared statements

---

## Testing Strategy

### Unit Testing Approach

Each new model method has a corresponding PHPUnit test verifying:
- Happy path returns expected type/shape
- Empty/null inputs return safe defaults (empty array or false)
- SQL uses bound parameters (no injection surface)

### Property-Based Testing Approach

**Property Test Library**: PHPUnit with data providers (existing setup uses `phpunit.phar`)

Key properties to test:
- `Project::search()`: for any combination of valid filter values, result set is a subset of `getAll()`
- `Notification::getUnreadCount()`: count equals number of rows with `is_read = 0` for that user
- `Message::findOrCreateThread()`: calling twice with same args returns same thread ID (idempotency)
- `Skill::syncUserSkills()`: after sync, `getUserSkills()` returns exactly the submitted skill IDs

### Integration Testing Approach

Manual smoke-test checklist per feature (no automated integration tests in scope):
- Each new route resolves without 404
- Auth guards redirect unauthenticated users
- Role guards redirect non-faculty users from faculty routes
- CSRF validation rejects requests without token

---

## Dependencies

No new external libraries required. All features use:
- PHP 8 built-ins (PDO, `password_hash`, `random_bytes`, `finfo`)
- Bootstrap 5.3 (CDN, already in header)
- FontAwesome 6.4 (CDN, already in header — used for notification bell, message icons)
- MySQL 5.7+ / MariaDB 10.3+ (existing database)

---

## Components and Interfaces

Summary of all new components introduced across the nine features:

| Component | Type | File | Purpose |
|---|---|---|---|
| `ProfileController` | Controller | `controllers/ProfileController.php` | User profile view and edit |
| `NotificationController` | Controller | `controllers/NotificationController.php` | Notification list and mark-read |
| `MessageController` | Controller | `controllers/MessageController.php` | Inbox, thread view, send message |
| `FacultyController` | Controller | `controllers/FacultyController.php` | Faculty dashboard, milestone verify, feedback |
| `Skill` | Model | `models/Skill.php` | Skill list, user skill sync |
| `Notification` | Model | `models/Notification.php` | Create, fetch, mark-read notifications |
| `Message` | Model | `models/Message.php` | Threads, messages, inbox |
| `User` (extended) | Model | `models/User.php` | `getFullProfile()`, `updateProfile()` |
| `Project` (extended) | Model | `models/Project.php` | `search()`, `updateStatus()`, `getAllWithMilestones()`, `getMilestonesForProject()`, `getFeedbackForProject()` |
| `Collaboration` (extended) | Model | `models/Collaboration.php` | `getMyApplications()` already exists |

Full interface definitions are documented per-feature in the sections above.

---

## Data Models

Summary of all database tables involved:

| Table | Status | Used By |
|---|---|---|
| `users` | Existing + `role` column added | Features 1, 5, 8 |
| `projects` | Existing | Features 2, 3, 4, 5, 7, 9 |
| `applications` | Existing | Features 3, 4, 7 |
| `skills` | Existing | Features 1, 5 |
| `user_skills` | Existing | Features 1, 5 |
| `project_skills` | Existing | Features 2, 5 |
| `project_milestones` | Existing | Features 8, 9 |
| `project_advisor_feedback` | Existing | Features 8, 9 |
| `notifications` | **New** | Feature 6 |
| `message_threads` | **New** | Feature 7 |
| `messages` | **New** | Feature 7 |

Full column definitions and migration SQL are in the "Database Migration SQL" section above.

---

## Correctness Properties

Properties that must hold across all features:

### Property 1: Authentication Invariant
Every controller action that mutates data checks `$_SESSION['user_id']` before executing. Unauthenticated requests are redirected to `auth/login`.

**Validates: Requirements 1.1, 3.1, 4.1, 6.1, 7.1, 8.1**

### Property 2: CSRF Invariant
Every POST handler calls `$this->validateCsrfToken()` before reading `$_POST` data. Requests with invalid tokens receive HTTP 403.

**Validates: Requirements 1.2, 4.2, 6.2, 7.2, 8.2**

### Property 3: Ownership Invariant
Project mutations (edit, delete, updateStatus) verify `project->owner_id == $_SESSION['user_id']`. Unauthorized attempts redirect to dashboard without mutation.

**Validates: Requirements 4.1, 4.2**

### Property 4: Role Invariant
Faculty-only actions (`FacultyController`) verify `$_SESSION['user_role'] === 'faculty'`. Non-faculty users are redirected.

**Validates: Requirements 8.1, 8.2**

### Property 5: SQL Injection Invariant
All database queries use PDO prepared statements with bound parameters. No user input is interpolated into SQL strings.

**Validates: Requirements 1.3, 2.1, 6.3, 7.3**

### Property 6: XSS Invariant
All user-supplied data rendered in views is wrapped in `htmlspecialchars()`.

**Validates: Requirements 1.3, 6.3, 7.3, 8.3**

### Property 7: Notification Consistency
For every application status change event, exactly one notification row is created for the affected user.

**Validates: Requirements 6.1, 6.2**

### Property 8: Message Thread Uniqueness
The `UNIQUE KEY (project_id, owner_id, collaborator_id)` on `message_threads` ensures at most one thread per project-owner-collaborator triple.

**Validates: Requirements 7.1**

### Property 9: Skill Sync Atomicity
`Skill::syncUserSkills()` deletes all existing user skills then inserts new ones within the same request. After the call, `getUserSkills()` returns exactly the submitted IDs.

**Validates: Requirements 1.1, 5.1**

### Property 10: Recommendation Exclusion
`getRecommendedProjects()` never returns projects owned by the requesting user.

**Validates: Requirements 5.1**

---

## Error Handling

Global error handling strategy across all new features:

| Scenario | Handling |
|---|---|
| Controller file not found | `index.php` returns HTTP 404 |
| View file not found | `Controller::view()` calls `die()` with sanitized path |
| Invalid CSRF token | HTTP 403, execution halted |
| Unauthenticated access to protected route | Redirect to `auth/login` |
| Non-faculty access to faculty route | Redirect to `auth/login` |
| Resource not found (project, thread, profile) | Redirect to safe fallback page |
| Avatar upload: invalid MIME type | Re-render form with error message |
| Avatar upload: file too large | Re-render form with error message |
| Empty message body | Re-render form with validation error |
| Invalid status value (not in whitelist) | HTTP 400, execution halted |
| DB query failure | PDO throws exception; uncaught = PHP error log |
