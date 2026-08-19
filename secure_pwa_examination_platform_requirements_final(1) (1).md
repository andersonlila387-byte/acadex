# Secure PWA Examination Platform — Full Product Requirements & Architecture

## 1. Project Overview

This project is a secure, scalable, location-aware online examination platform designed primarily for lecturers and students.

The platform will use a **Progressive Web App (PWA)** as the primary student examination interface so that students can participate using:

- Android phones
- iPhones/iPads
- Windows laptops/desktops
- macOS computers
- Other modern browsers that support the required web capabilities

Students should not be required to download an APK, EXE, or App Store application to participate.

The system will also have a lecturer/admin web dashboard for creating, scheduling, monitoring, grading, managing retakes, and exporting examination records.

The platform must be designed **offline-first**, meaning temporary internet failure must not automatically prevent a student from continuing an examination or permanently losing their answers.

The platform should also support a **local venue/server mode** as an additional reliability mechanism for examination venues with poor or unavailable internet.

---

# 2. Core Product Goals

The system should achieve the following:

1. Allow lecturers to create and conduct examinations online.
2. Allow students to take examinations from phones, tablets, laptops, and desktops.
3. Work as a PWA without requiring a native app installation.
4. Restrict examination participation to an approved physical venue/location.
5. Provide strong browser-based anti-cheating controls.
6. Prevent or discourage tab switching, application switching, copying, pasting, and other suspicious behavior as far as browser capabilities allow.
7. Provide screenshot/screen-capture protection or deterrence where the platform and operating system permit it, while not claiming impossible 100% protection on every device.
8. Continue working during temporary internet failures.
9. Save answers locally and synchronize them automatically when connectivity returns.
10. Support local venue networking/server fallback.
11. Handle thousands of students and large simultaneous submission bursts.
12. Prevent duplicate submissions.
13. Provide automatic submission when the official exam deadline is reached.
14. Distinguish completed, interrupted, absent, pending, and failed submissions.
15. Provide controlled retake/makeup functionality.
16. Shuffle questions and answer options for retakes and, where desired, normal attempts.
17. Support objective and theory questions.
18. Provide built-in calculators and other lecturer-approved tools.
19. Allow lecturers to monitor examination status in real time.
20. Allow lecturers to view, grade, export, download, and print examination records/results.
21. Preserve an auditable history of attempts, violations, submissions, and retakes.
22. Be reusable by multiple lecturers rather than being tied to one lecturer.

---

# 3. Platform Model

## 3.1 Primary Platform: Progressive Web App

The student-facing examination system will be a PWA.

The PWA will:

- Run directly from a web URL.
- Work in supported mobile and desktop browsers.
- Be installable to a device home screen where supported.
- Provide an app-like experience.
- Cache required application assets for offline operation.
- Use local browser storage for offline examination state.
- Synchronize data with the server whenever connectivity is available.

Students can access the system through a link such as:

`https://exam.example.com`

They may optionally install the PWA to their device.

## 3.2 Lecturer/Admin Platform

Lecturers and administrators will use a web dashboard.

The dashboard will provide:

- Lecturer registration/login
- Student management
- Course management
- Level/class management
- Exam creation
- Question management
- Exam scheduling
- Venue/geofence configuration
- Student assignment
- Exam monitoring
- Violation monitoring
- Submission monitoring
- Grading
- Retake management
- Result management
- Export/download/printing
- Reports and analytics

## 3.3 Optional Future Secure Clients

The PWA is the primary platform.

If an institution later requires stronger OS-level lockdown than browsers can provide, optional native secure clients can be introduced for Android and Windows without replacing the core backend.

The central API/database remains the same.

---

# 4. User Roles

## 4.1 Super Administrator

The super administrator manages the entire platform.

Capabilities may include:

- Manage institutions
- Manage lecturers
- Manage students
- Manage courses
- Manage system settings
- View system-wide examinations
- Manage subscriptions/plans if the platform becomes SaaS
- View system logs
- Manage permissions
- Manage security policies
- Manage platform-wide settings

## 4.2 Lecturer

Lecturers can:

- Create exams
- Create questions
- Import questions
- Assign exams to students/classes
- Set examination venue
- Set location radius
- Set duration
- Set minimum submission time
- Configure allowed tools
- Configure security policies
- Start/publish exams
- Monitor students
- View violations
- View submissions
- Grade theory questions
- View automatic objective scores
- Export results
- Print/download examination records
- Approve retakes
- Create makeup exams
- Select students for retakes
- Automatically select eligible students for retakes

## 4.3 Student

Students can:

- Register/login
- Complete profile
- View assigned exams
- Join an examination
- Verify identity
- Verify examination location
- Enter secure exam mode
- Answer questions
- Use approved tools
- Save answers automatically
- Continue during temporary network loss
- Submit exams
- View submission status
- View results when released
- Participate in approved retakes

---

# 5. Student Registration and Authentication

Students should have individual accounts.

Possible identity information:

- Full name
- Student ID/matriculation number
- Email
- Phone number
- Department
- Faculty
- Level
- Programme
- Institution
- Password
- Optional profile photo

The system should support lecturer-controlled enrollment.

A lecturer can assign an exam to:

- Individual students
- A course
- A class
- A department
- A level
- A selected group

Students should not automatically gain access to every examination in the system.

---

# 6. Lecturer Exam Creation

The lecturer should be able to create an examination through a guided form.

Example:

## Basic Information

- Examination title
- Course code
- Course title
- Department
- Level
- Semester/session
- Academic year
- Instructions

## Timing

- Start date
- Start time
- End date/time
- Duration
- Minimum time before manual submission
- Grace period
- Auto-submit behavior

## Questions

- Number of questions
- Objective questions
- Theory questions
- Short answer
- True/False
- Multiple-choice
- Multiple-select
- Numerical questions

## Security

- Location required
- Allowed radius
- Fullscreen required
- Camera required/optional
- Copy/paste restriction
- Question randomization
- Answer randomization
- Violation threshold
- Auto-submit policy

## Tools

- Calculator allowed
- Scientific calculator
- Formula/reference sheet
- Lecturer-provided resources
- Other approved tools

---

# 7. Question Management

The platform should provide a question bank.

Questions should support categories such as:

- Multiple Choice
- Multiple Select
- True/False
- Short Answer
- Numerical
- Theory/Essay

Each question can have:

- Question text
- Images
- Equations
- Options
- Correct answer
- Marks
- Difficulty
- Topic/category
- Explanation
- Question tags

The lecturer should be able to reuse questions across multiple exams.

---

# 8. Question Randomization

The system should support randomization.

Possible randomization:

1. Shuffle question order.
2. Shuffle answer-option order.
3. Select random questions from a question bank.
4. Generate different question sets for different students.
5. Use different randomization seeds for different attempts.

This is especially important for retakes.

Example:

Original:

Question 1 = A  
Question 2 = B  
Question 3 = C

Retake:

Question 1 = C  
Question 2 = A  
Question 3 = B

The underlying questions may remain related, but the order is changed.

---

# 9. Examination Venue and Location Restriction

The lecturer should be able to select an examination venue on a map.

The lecturer can define:

- Latitude
- Longitude
- Venue name
- Allowed radius

Example:

**Venue:** University Computer Science Laboratory  
**Radius:** 100 meters

A student outside the allowed area should not be allowed to start the examination.

## Continuous Location Validation

Location should not be checked only at login.

The system should periodically validate the student's location during the examination where browser/device permissions permit.

Possible states:

- Location verified
- Location temporarily unavailable
- Outside permitted radius
- Location permission denied
- Suspicious location state

The lecturer should be able to configure what happens when location verification fails.

Possible actions:

- Warning
- Temporary pause
- Grace period
- Examination termination
- Manual review

## Location Security

GPS alone should not be treated as perfect proof of physical presence.

Where appropriate, future versions can combine:

- GPS
- Wi-Fi/venue network
- Bluetooth beacon
- Device integrity signals
- Other venue verification methods

The system should avoid claiming that GPS can never be spoofed.

---

# 10. Examination Security / Anti-Cheating

The PWA should implement the strongest controls that normal web technology allows.

## 10.1 Fullscreen

The system should request fullscreen when the examination begins.

If the student exits fullscreen:

- Record a violation.
- Warn the student.
- Optionally require re-entry.
- Escalate after repeated violations.

## 10.2 Tab Switching

The system should detect when the examination page becomes hidden or loses visibility.

Use browser visibility mechanisms to detect:

- Tab changes
- Browser minimization
- Window switching
- Page backgrounding

Possible action:

`Visibility lost -> violation logged -> warning`

## 10.3 Application Switching

A normal website cannot guarantee that operating-system application switching is impossible.

However, the platform can detect when the browser loses focus and record the event.

For maximum lockdown, optional native clients can be introduced later.

## 10.4 Copy/Paste

Restrict:

- Copy
- Paste
- Cut
- Drag/drop of text
- Text selection where appropriate

These are deterrents and should not be treated as absolute device-level security.

## 10.5 Right Click

Disable right-click/context menu where appropriate.

## 10.6 Keyboard Shortcuts

Detect and restrict suspicious shortcuts where browser APIs allow.

Examples:

- Ctrl+C
- Ctrl+V
- Ctrl+X
- Ctrl+P
- Developer-tool shortcuts
- Browser navigation shortcuts where detectable

The platform must not assume that JavaScript can control every operating-system shortcut.

---

# 11. Screenshot and Screen Recording Protection

A normal website cannot guarantee that screenshots are impossible on every operating system.

The platform should therefore use a layered approach.

Possible web controls:

- Hide/blur exam content when page visibility is lost where appropriate.
- Detect suspicious focus/visibility changes.
- Discourage copying.
- Record suspicious behavior.
- Display warnings.
- Avoid exposing unnecessary answer information outside the active exam.

Native secure clients may later provide stronger OS-level screenshot restrictions.

The product should never claim:

> "100% screenshot prevention on every device."

A student can always photograph a physical screen using another device.

---

# 12. AI/ChatGPT and External Application Restrictions

The platform should make normal access to external resources difficult by combining:

- Fullscreen
- Focus/visibility monitoring
- Copy/paste restrictions
- Location validation
- Violation logging
- Camera/proctoring options
- Optional native lockdown clients

The system should not claim that browser software can detect every possible AI service.

The primary strategy is to restrict access to external applications and detect suspicious behavior where technically possible.

---

# 13. Camera/Proctoring (Optional)

The platform may optionally request camera access.

Possible features:

- Verify that a face is present
- Detect camera disabled
- Detect prolonged absence from camera
- Record examination snapshots where legally and institutionally permitted
- Flag suspicious situations for lecturer review

Camera-based monitoring should be configurable because privacy and institutional policies may differ.

---

# 14. Built-in Calculator

Students should not need to leave the examination environment to use a calculator.

The exam can provide:

- Basic calculator
- Scientific calculator
- Other approved calculator types

The lecturer can configure:

`Calculator: Allowed / Disabled`

If disabled, the calculator should not be displayed.

---

# 15. Server-Controlled Timer

The server must be authoritative for examination timing.

The client should never be trusted as the only source of time.

Example:

```text
Start: 10:00:00
Deadline: 10:30:00
```

The PWA receives the official exam deadline.

Changing the device's clock must not provide additional examination time.

When the deadline is reached:

1. Exam becomes locked.
2. Answers are finalized locally.
3. Submission is queued.
4. Synchronization occurs when connectivity is available.

---

# 16. Minimum Submission Time

The lecturer can set a minimum amount of time before students can manually submit.

Example:

Exam duration: 30 minutes  
Minimum submission time: 5 minutes

The student cannot manually submit before 5 minutes have elapsed.

At 5 minutes:

`Submit` becomes available.

The exam still automatically ends at 30 minutes.

---

# 17. Offline-First Examination

Offline capability is a core requirement.

Temporary network loss must not automatically terminate the examination.

Before starting, the PWA should obtain and cache the required examination package.

This can include:

- Exam configuration
- Questions
- Images/resources
- Student attempt information
- Official start/deadline information
- Security configuration

The student can then continue taking the examination if the network temporarily disappears.

---

# 18. Local Answer Storage

Answers must be continuously saved locally.

Do not wait until the final Submit button.

Example:

```text
Question 1 -> saved locally
Question 2 -> saved locally
Question 3 -> saved locally
...
```

Browser storage such as IndexedDB should be used for structured offline examination data.

Local data should be protected as much as practical.

---

# 19. Synchronization System

The PWA should maintain an offline synchronization queue.

Example:

```text
Answer event 001 -> Synced
Answer event 002 -> Synced
Answer event 003 -> Pending
Answer event 004 -> Pending
```

When connectivity returns:

```text
Pending events
       ↓
Synchronization API
       ↓
Server
       ↓
Acknowledgement
       ↓
Marked as synchronized
```

Synchronization should be retry-safe.

---

# 20. Offline Submission

If the student presses Submit while offline:

1. Lock the examination.
2. Save the final answers locally.
3. Generate a submission record.
4. Mark the attempt as `SUBMITTED_PENDING_SYNC`.
5. Prevent further editing.
6. Automatically synchronize when a connection becomes available.

The student should see:

> Examination submitted locally. Waiting for network synchronization.

The system must not tell the student that the lecturer has received it until the server has actually acknowledged it.

---

# 21. Student Device Shutdown / Crash Recovery

The system must continuously persist the current examination state.

If the device:

- Shuts down
- Restarts
- Browser closes unexpectedly
- PWA closes
- Battery dies
- Application crashes

the student should be able to recover the locally saved attempt where the examination deadline and security rules still allow recovery.

After restart:

```text
Recover existing examination?
YES
```

The system restores the saved state.

The server retains the last synchronized state.

---

# 22. Auto-Submission

Auto-submission must not depend solely on internet connectivity.

At the official deadline:

- The exam is locked locally.
- The final answer state is preserved.
- A submission package is created.
- If online, it uploads immediately.
- If offline, it enters the synchronization queue.

When connectivity returns, the final submission is automatically uploaded.

---

# 23. Local Venue Server

For venues with unreliable or unavailable internet, the system should support a local examination network as an optional advanced feature.

Example:

```text
Students
   ↓
Venue Wi-Fi
   ↓
Local Exam Server
   ↓
Lecturer/Admin Device
   ↓
Cloud synchronization when internet returns
```

This allows students to communicate with a local server even when mobile data or the wider internet is unavailable.

The local server can temporarily store:

- Student authentication/session data
- Exam packages
- Answers
- Violations
- Submission records

When external internet becomes available:

```text
Local Server
     ↓
Cloud Server
     ↓
Synchronize
```

This provides an additional layer of resilience.

---

# 24. Submission Status Management

Every examination attempt should have a clear state.

Recommended statuses:

- `NOT_STARTED`
- `IN_PROGRESS`
- `INTERRUPTED`
- `SUBMITTED_PENDING_SYNC`
- `SUBMITTED`
- `AUTO_SUBMITTED`
- `EXPIRED`
- `ABSENT`
- `RETAKE_ELIGIBLE`
- `RETAKE_APPROVED`
- `RETAKE_COMPLETED`
- `CANCELLED`
- `MANUAL_REVIEW`

This prevents the system from treating every unsuccessful attempt as a generic failure.

---

# 25. Retake and Makeup System

Retakes must distinguish between different circumstances.

## 25.1 Completed Exam

If the student:

- Took the examination successfully
- Reached the end normally
- Submitted successfully

Then:

`COMPLETED -> NOT RETAKE ELIGIBLE BY DEFAULT`

The lecturer can manually override this.

## 25.2 Interrupted Examination

Example:

30-minute exam.

Student reaches 25 minutes.

Their device crashes or another legitimate technical interruption occurs.

If the system does not receive a successful final submission:

`INTERRUPTED -> RETAKE ELIGIBLE`

The lecturer can approve the retake.

## 25.3 Absent Student

If the student never starts the exam:

`ABSENT -> RETAKE ELIGIBLE`

The lecturer can select these students for a makeup examination.

## 25.4 Submission Pending Synchronization

If a student completed the examination but the final submission is still waiting for synchronization:

`SUBMITTED_PENDING_SYNC -> MANUAL REVIEW`

Do not immediately classify this student as a failed submission.

The system should first attempt synchronization.

---

# 26. Automatic Retake Selection

The lecturer should be able to click:

`Select all eligible students`

The system selects students with configured eligible statuses such as:

- ABSENT
- INTERRUPTED
- FAILED TECHNICAL SUBMISSION
- Other lecturer-approved categories

Students with successfully completed attempts are excluded by default.

The lecturer can manually add or remove students.

---

# 27. Retake Configuration

A lecturer can configure:

- Retake date
- Retake time
- Duration
- Venue
- Location radius
- Maximum attempts
- Questions
- Question pool
- Randomization
- Answer-option shuffling
- Calculator permissions
- Security rules

The original attempt must remain preserved.

A retake must create a separate attempt record.

---

# 28. Question and Option Shuffling for Retakes

Retake attempts should support:

- Question order randomization
- Option order randomization
- Question pool randomization

This prevents students from receiving the exact same sequence.

The original examination record must remain unchanged.

---

# 29. Real-Time Lecturer Monitoring

The lecturer dashboard should show the current examination state.

Example:

```text
Total students: 100

Completed: 82
In progress: 10
Interrupted: 3
Offline: 2
Pending sync: 1
Absent: 2
```

The lecturer should be able to drill down into individual students.

Possible information:

- Student name
- Student ID
- Start time
- Last synchronization time
- Current status
- Remaining time
- Submission status
- Location status
- Violation count
- Technical interruption history

---

# 30. Violation Engine

Security events should be recorded.

Examples:

- Fullscreen exited
- Page visibility lost
- Browser focus lost
- Copy attempt
- Paste attempt
- Right-click attempt
- Location outside radius
- Camera disabled
- Network disconnected
- Network restored
- Device restart
- Unexpected session interruption
- Suspicious synchronization event

Each event should contain:

- Student
- Exam
- Attempt
- Event type
- Timestamp
- Relevant metadata
- Severity
- Action taken

The lecturer should be able to review violations.

---

# 31. Network Failure Monitoring

The system should distinguish:

- Online
- Offline
- Reconnecting
- Synchronized
- Pending synchronization
- Server unavailable

The student should not be unnecessarily frightened by normal temporary network loss.

Example:

> Connection lost. Your answers are saved locally. You may continue your examination.

When restored:

> Connection restored. Synchronizing your answers...

---

# 32. Large-Scale Concurrent Examinations

The architecture must support thousands of students.

The system should not depend on every student performing a large database transaction at the exact same moment.

Use:

- Load balancing
- Horizontally scalable Go API instances
- Database connection pooling
- Redis/cache where appropriate
- Submission queue
- Background workers
- CDN for static assets
- Efficient database indexes
- Batch synchronization
- Idempotent submission operations

---

# 33. Submission Queue

When thousands of students submit at nearly the same time:

```text
Students
   ↓
Load Balancer
   ↓
Go API
   ↓
Submission Queue
   ↓
Workers
   ↓
PostgreSQL
```

The queue absorbs bursts.

The API should quickly acknowledge that the submission has been safely accepted for processing.

Workers then finalize submissions without overwhelming the database.

---

# 34. Continuous Answer Synchronization

The final Submit operation should not be responsible for uploading every answer from scratch.

Answers should be synchronized throughout the examination.

Possible strategy:

- Save every change locally immediately.
- Batch synchronization periodically.
- Retry failed synchronization.
- Upload only changes since the previous successful sync.
- Final submission confirms and locks the attempt.

This significantly reduces the load during mass submission.

---

# 35. Idempotent Submissions

A student may accidentally press Submit more than once or a request may be retried because of network conditions.

The system must not create duplicate submissions.

Each attempt should have a unique attempt/submission identifier.

If the same submission is received multiple times:

`First request -> process`

`Repeated request -> return existing result`

No duplicate examination record should be created.

---

# 36. CDN and Static Asset Delivery

Static PWA resources should be served through a CDN where appropriate.

Examples:

- JavaScript
- CSS
- Images
- Icons
- Fonts
- PWA assets

This reduces pressure on the API server.

Dynamic API requests should handle:

- Authentication
- Questions
- Answers
- Timers
- Location
- Violations
- Submission
- Results

---

# 37. Database Architecture

Recommended primary database:

**PostgreSQL**

Possible major tables/entities:

- users
- students
- lecturers
- institutions
- departments
- programmes
- levels
- courses
- exams
- exam_assignments
- questions
- question_options
- question_pools
- exam_attempts
- answers
- answer_events
- submissions
- violations
- locations
- retakes
- retake_students
- results
- audit_logs

The database must use proper indexing and transaction handling.

---

# 38. Backend Architecture

Recommended backend:

**Go (Golang)**

Responsibilities:

- Authentication
- Authorization
- Exam management
- Student management
- Question management
- Timer/session management
- Location validation
- Answer synchronization
- Submission handling
- Retake management
- Results
- Reports
- Real-time events
- Security events
- API rate limiting

---

# 39. Frontend Architecture

Recommended frontend:

- HTML
- CSS
- Tailwind CSS
- JavaScript

The exam interface should be responsive.

Layouts must work on:

- Small phones
- Large phones
- Tablets
- Laptops
- Desktop monitors

The frontend should avoid unnecessary dependencies and remain lightweight for poor networks.

---

# 40. PWA Architecture

The PWA should include:

- Web App Manifest
- Service Worker
- Cache strategy
- IndexedDB
- Offline detection
- Synchronization queue
- Installable home-screen experience
- App-like navigation
- Local state recovery

The service worker should cache only safe/static resources and approved exam data.

Sensitive examination data should be handled carefully and protected as much as practical.

---

# 41. Security Model

The system must assume the client device is potentially untrusted.

Never trust:

- Client timer
- Client score
- Client location alone
- Client submission status
- Client permissions
- Client JavaScript
- Client-generated marks

The server should verify important operations.

The server is authoritative for:

- Exam availability
- Attempt status
- Official deadline
- Maximum attempts
- Student eligibility
- Final score where automatic grading is used
- Submission state
- Retake eligibility
- Lecturer permissions

---

# 42. Encryption

Use HTTPS/TLS for all server communication.

Sensitive locally stored examination data should be protected as much as the browser environment allows.

Server-side sensitive data should be encrypted or protected according to the institution's security requirements.

Passwords must never be stored as plain text.

Use strong password hashing.

Authentication tokens must be securely managed.

---

# 43. Results and Automatic Grading

Objective questions should be automatically graded.

Supported automatic grading may include:

- Multiple choice
- True/False
- Multiple select
- Numerical answers
- Short answers where deterministic rules are appropriate

Theory/essay questions should normally be manually graded by the lecturer.

The result system should calculate:

- Raw score
- Total marks
- Percentage
- Grade
- Pass/fail status where configured

---

# 44. Theory Question Grading

Lecturers should have a grading interface.

Example:

```text
Student: John Doe
Question 4
Maximum mark: 10

Student answer:
[essay]

Lecturer mark:
[ 8 / 10 ]

Comment:
[Good explanation...]
```

The final result should update automatically after grading.

---

# 45. Result Release

Lecturers should control whether students can see their results.

Possible settings:

- Release immediately
- Release after exam closes
- Release after manual grading
- Release on specified date
- Never release automatically

---

# 46. Download and Printing

The platform should provide downloadable/printable examination records.

Possible exports:

- Student result
- Student answer sheet
- Examination report
- Class result
- Score sheet
- Attendance/participation report
- Violation report
- Retake report
- Submission report

Possible formats:

- PDF
- CSV
- Excel/XLSX
- Printable HTML

For example, a lecturer can download a complete exam report containing:

- Student information
- Questions
- Student answers
- Correct answers where authorized
- Marks
- Final score
- Submission status
- Time information
- Violation information

---

# 47. Examination File / PDF Generation

The system should be able to generate a structured PDF examination record.

Possible PDF types:

## Student Answer Report

Includes:

- Student name
- Student ID
- Course
- Exam
- Date
- Questions
- Student answers
- Marks
- Final score

## Lecturer Exam Report

Includes:

- Examination details
- Student list
- Scores
- Submission states
- Attendance
- Violations
- Retakes

The system should provide print-friendly output.

---

# 48. Audit Trail

Important actions must be logged.

Examples:

- Lecturer created exam
- Lecturer changed exam
- Lecturer published exam
- Student started exam
- Student answered question
- Student disconnected
- Student reconnected
- Student exited fullscreen
- Student submitted
- System auto-submitted
- Lecturer approved retake
- Lecturer changed marks
- Lecturer released results

Audit logs should not be editable by ordinary users.

---

# 49. Exam Lifecycle

The exam should move through clear states:

```text
DRAFT
  ↓
SCHEDULED
  ↓
PUBLISHED
  ↓
OPEN
  ↓
IN_PROGRESS
  ↓
CLOSED
  ↓
GRADING
  ↓
RESULTS_RELEASED
```

Retakes have their own lifecycle.

---

# 50. Student Attempt Lifecycle

```text
ASSIGNED
   ↓
NOT_STARTED
   ↓
IN_PROGRESS
   ↓
 ┌───────────────┬──────────────────┐
 ↓               ↓                  ↓
SUBMITTED     INTERRUPTED        EXPIRED
 ↓               ↓                  ↓
COMPLETED    RETAKE REVIEW      AUTO-SUBMITTED
```

If eligible:

```text
INTERRUPTED / ABSENT
        ↓
RETAKE_APPROVED
        ↓
RETAKE_ATTEMPT
        ↓
COMPLETED
```

---

# 51. Handling Students Who Never Submit

The lecturer dashboard must clearly identify students who have not successfully completed an attempt.

Possible categories:

- Never started
- Started but abandoned
- Interrupted
- Offline pending sync
- Submission failed
- Successfully submitted
- Auto-submitted
- Retake eligible

This prevents legitimate technical failures from being confused with deliberate non-submission.

---

# 52. Automatic Retake Eligibility

The system can automatically flag students for retake based on configurable rules.

Example:

Eligible:

- ABSENT
- INTERRUPTED
- TECHNICAL FAILURE
- FAILED FINAL SYNCHRONIZATION

Not automatically eligible:

- COMPLETED
- SUCCESSFULLY SUBMITTED
- AUTO-SUBMITTED AT NORMAL DEADLINE

However, the lecturer always has the ability to manually override eligibility.

---

# 53. Retake Integrity

A retake must never overwrite the original attempt.

Each attempt must have a unique record.

Example:

```text
Student A
   Exam CSC401
      Attempt 1 -> Interrupted
      Attempt 2 -> Retake
```

Both records remain available to the lecturer.

---

# 54. Local + Cloud Hybrid Architecture

For advanced deployment:

```text
                CLOUD
        ┌───────────────────┐
        │ Go API             │
        │ PostgreSQL         │
        │ Redis              │
        │ Queue/Workers      │
        └─────────┬─────────┘
                  │
             Internet
                  │
          ┌───────┴───────┐
          │ Venue Network │
          └───────┬───────┘
                  │
          Local Exam Server
                  │
        ┌─────────┼─────────┐
        │         │         │
      Student   Student   Student
```

The local server can temporarily act as the venue's examination authority.

After internet recovery:

`Local Server -> Cloud Server -> Reconciliation`

This provides strong resilience against internet outages.

---

# 55. Data Reconciliation

When local and cloud data synchronize, the server must avoid duplicates and conflicts.

Every important event should have a unique identifier.

Example:

```text
attempt_id
event_id
student_id
exam_id
timestamp
sequence_number
```

The server can recognize already-received events.

---

# 56. Network Resilience

The PWA should handle:

- Slow network
- Temporary disconnect
- Reconnect
- Intermittent connection
- Server timeout
- API failure
- Local network failure

The user should not lose answers because of a temporary network problem.

Use:

- Retry with backoff
- Local queue
- Acknowledgements
- Idempotency
- Local persistence
- Connection status indicators

---

# 57. Scalability Target

The architecture should be designed to support thousands of concurrent students.

Initial target should be load-tested rather than assumed.

Important load tests:

- 100 concurrent students
- 500
- 1,000
- 5,000
- 10,000 where required

Critical test:

**Thousands of students submitting within a few seconds.**

The system should use:

- Load balancer
- Multiple API instances
- Submission queue
- Workers
- Database connection pool
- Database indexes
- CDN
- Caching
- Batch synchronization

---

# 58. Hosting Strategy

The first deployment does not need massive infrastructure.

Start with a properly configured cloud VPS or managed infrastructure.

As usage grows:

```text
1 API server
    ↓
2 API servers
    ↓
Load balancer
    ↓
Multiple API servers
```

Database and worker resources can also scale independently.

Hosting cost will depend heavily on:

- Number of concurrent students
- Exam frequency
- File/image usage
- Video/camera proctoring
- Storage
- Bandwidth
- Number of institutions

Text/MCQ examinations are much cheaper to operate than continuous video proctoring.

---

# 59. Recommended Technology Stack

## Backend

**Go (Golang)**

## Database

**PostgreSQL**

## Cache / temporary state

**Redis**

## Queue

Redis-backed queue initially, or a dedicated message broker when scale requires it.

## Frontend

- HTML
- Tailwind CSS
- JavaScript

## PWA

- Service Worker
- Web App Manifest
- IndexedDB

## Lecturer Dashboard

Same web frontend technology.

## Optional future native clients

- Android: Kotlin
- Windows: C#/.NET

---

# 60. Suggested High-Level Project Structure

```text
secure-exam-platform/
│
├── backend/
│   ├── cmd/
│   ├── internal/
│   │   ├── auth/
│   │   ├── users/
│   │   ├── students/
│   │   ├── lecturers/
│   │   ├── exams/
│   │   ├── questions/
│   │   ├── attempts/
│   │   ├── answers/
│   │   ├── submissions/
│   │   ├── locations/
│   │   ├── violations/
│   │   ├── retakes/
│   │   ├── results/
│   │   ├── reports/
│   │   └── sync/
│   └── migrations/
│
├── frontend/
│   ├── admin/
│   ├── student/
│   ├── shared/
│   ├── assets/
│   └── pwa/
│
├── worker/
│   ├── submission/
│   ├── grading/
│   ├── reports/
│   └── synchronization/
│
├── local-server/
│   └── venue-mode/
│
└── docs/
```

---

# 61. Security Principle

The system should follow this principle:

> **The client improves usability and security, but the server remains the authority.**

Never rely on the browser alone for critical decisions.

The server must validate:

- Student identity
- Exam eligibility
- Attempt count
- Exam timing
- Submission state
- Retake eligibility
- Marks
- Permissions

---

# 62. Important Limitations

The system should clearly understand technical boundaries.

A normal PWA cannot guarantee:

- Absolute prevention of all screenshots
- Absolute prevention of OS-level application switching
- Absolute prevention of cheating
- Detection of every AI tool
- Detection of a second physical device
- Perfect GPS anti-spoofing

The goal is **strong layered security**, not an impossible promise of perfect prevention.

---

# 63. Recommended Security Philosophy

Use multiple layers:

```text
Authentication
      +
Location
      +
Fullscreen
      +
Visibility monitoring
      +
Copy/paste restrictions
      +
Question randomization
      +
Server timer
      +
Continuous answer saving
      +
Violation logging
      +
Optional camera
      +
Offline integrity
      +
Optional native lockdown client
```

The more layers are combined, the harder it becomes to cheat.

---

# 64. Example Complete Examination Flow

## Lecturer

1. Login.
2. Create course/exam.
3. Add questions.
4. Configure marks.
5. Set objective/theory questions.
6. Set duration.
7. Set minimum submission time.
8. Set examination venue.
9. Set geofence radius.
10. Configure calculator.
11. Configure security rules.
12. Select students.
13. Schedule/publish exam.
14. Share exam link/code.

## Student

1. Open PWA.
2. Login.
3. Select assigned exam.
4. Verify identity.
5. Grant location permission.
6. Verify examination venue.
7. Download/cache examination package.
8. Confirm readiness.
9. Start exam.
10. Timer begins.
11. Answers are saved locally.
12. Answers synchronize whenever possible.
13. Student continues during temporary network failure.
14. Student submits.
15. Exam locks.
16. Submission synchronizes.
17. Server confirms receipt.

## If Network Fails

```text
Network lost
    ↓
Exam continues
    ↓
Answers saved locally
    ↓
Network returns
    ↓
Automatic synchronization
```

## If Device Crashes

```text
Device crashes
    ↓
Saved local state remains
    ↓
Student restarts
    ↓
Exam state recovered
    ↓
Continue if deadline/security rules allow
```

## If Student Submits Offline

```text
Submit
    ↓
Exam locked
    ↓
Submission stored locally
    ↓
PENDING SYNC
    ↓
Connection returns
    ↓
Automatic upload
    ↓
SERVER CONFIRMS
```

---

# 65. Example Retake Flow

### Normal completed student

```text
Started
  ↓
Completed
  ↓
Submitted
  ↓
No automatic retake
```

### Interrupted student

```text
Started
  ↓
Device/network failure
  ↓
No successful completion
  ↓
INTERRUPTED
  ↓
RETAKE ELIGIBLE
  ↓
Lecturer approval
  ↓
Retake
  ↓
Question/option shuffle
```

### Absent student

```text
Never started
  ↓
ABSENT
  ↓
RETAKE ELIGIBLE
  ↓
Lecturer approval
  ↓
Makeup exam
```

---

# 66. Lecturer Reports

The lecturer should be able to generate:

- Full class result
- Individual student result
- Student answer sheet
- Examination attendance report
- Submission report
- Incomplete examination report
- Retake eligibility report
- Retake results
- Violation report
- Technical failure report
- Final score sheet

Exports should support:

- PDF
- Excel/XLSX
- CSV
- Print-friendly HTML

---

# 67. Multi-Lecturer / Multi-Tenant Future

The system should be designed so multiple lecturers can use the same platform.

Each lecturer should only access authorized:

- Students
- Courses
- Exams
- Results
- Reports

If the platform becomes a SaaS product, institutions can be separated using a multi-tenant architecture.

Example:

```text
Platform
 ├── Institution A
 │    ├── Lecturer 1
 │    └── Lecturer 2
 │
 ├── Institution B
 │    ├── Lecturer 3
 │    └── Lecturer 4
 │
 └── Institution C
      └── Lecturer 5
```

---

# 68. Future Features

Potential future additions:

- Institution management
- Subscription billing
- Question bank marketplace
- AI-assisted question generation
- AI-assisted theory grading
- Advanced proctoring
- Face verification
- Browser/device integrity checks
- Bluetooth venue verification
- Native lockdown applications
- Local exam server appliance
- Advanced analytics
- Performance statistics
- Question difficulty analysis
- Student performance trends
- LMS integrations
- University authentication/SSO
- Email/SMS notifications

AI features must not replace lecturer authority for high-stakes grading without appropriate review.

---

# 69. MVP Scope

The first version should focus on the core reliable examination system.

### MVP

- Student authentication
- Lecturer authentication
- Course management
- Exam creation
- Question bank
- Objective questions
- Theory questions
- Exam scheduling
- Student assignment
- Location verification
- Timer
- Minimum submission time
- PWA installation
- Offline answer storage
- Automatic synchronization
- Offline submission queue
- Auto-submit
- Basic anti-cheating controls
- Submission statuses
- Automatic objective grading
- Manual theory grading
- Results
- PDF/CSV/Excel exports
- Basic retake management
- Lecturer monitoring

### Phase 2

- Local venue server
- Advanced synchronization
- Camera monitoring
- Advanced violation analysis
- More robust geofencing
- Advanced analytics
- Large-scale load optimization

### Phase 3

- Optional Android secure client
- Optional Windows lockdown client
- Institution/SaaS multi-tenancy
- Advanced proctoring
- Additional integrations

---

# 70. Final Architecture Decision

The agreed primary architecture is:

```text
                     STUDENTS
                         │
               ┌─────────┴─────────┐
               │                   │
           Mobile PWA          Desktop PWA
         iPhone/Android       Windows/macOS
               │                   │
               └─────────┬─────────┘
                         │
                    HTTPS/API
                         │
                 ┌───────▼────────┐
                 │   Go Backend   │
                 └───────┬────────┘
                         │
          ┌──────────────┼──────────────┐
          │              │              │
     PostgreSQL        Redis          Queue
          │              │              │
          │              │          Workers
          │              │              │
          └──────────────┼──────────────┘
                         │
                   Lecturer Portal
                         │
                   Reports/Results
```

Optional venue fallback:

```text
Student PWAs
      ↓
Venue Wi-Fi
      ↓
Local Exam Server
      ↓
Cloud Synchronization
      ↓
Central PostgreSQL
```

The primary philosophy is:

**PWA-first, offline-first, server-authoritative, location-aware, scalable, and security-layered.**

The system should prioritize reliability first, then security controls, while being honest about what browser technology can and cannot guarantee.


# 91. Updated Examination Entry, Waiting Room, Attendance and Lecturer-Controlled Start

The examination will use a **shareable exam link** as the primary entry mechanism.

The lecturer can generate/share an examination link such as:

`https://exam.example.com/join/EXAM-CODE`

Students who receive the link can open it from a phone, tablet, laptop, or desktop.

## Student Entry Flow

```text
Exam Link
    ↓
Student opens link
    ↓
Login / registration
    ↓
Student identity displayed
    ↓
Accept examination rules
    ↓
Location verification
    ↓
Request to join
    ↓
Waiting Room
    ↓
Lecturer approval
    ↓
WAITING FOR EXAM TO START
    ↓
Lecturer clicks START
    ↓
Exam begins
```

Students must not see examination questions while they are waiting for approval or before the lecturer starts the examination.

## Student Information

When a student joins, the lecturer should be able to see relevant information such as:

- Full name
- Student ID/matriculation number
- Department/programme where available
- Join time
- Location verification status
- Connection status
- Approval status

The system should not require direct access to the institution's student database. Students can have accounts on the platform, while the lecturer controls participation for each individual examination.

---

# 92. Real-Time Waiting Room

Before the examination starts, approved/eligible students remain in a waiting room.

Student display:

```text
┌───────────────────────────────┐
│       EXAM WAITING ROOM       │
│                               │
│ You have joined the exam.     │
│                               │
│ Location: ✓ Verified          │
│ Status: Waiting for lecturer  │
│                               │
│ Please remain in the venue.   │
└───────────────────────────────┘
```

The waiting room prevents premature access to questions.

---

# 93. Lecturer Real-Time Attendance Dashboard

The lecturer should have a live attendance/waiting-room dashboard.

Example:

```text
EXAM: CSC 401
VENUE: Computer Laboratory

Students joined: 72
Approved: 68
Waiting: 4
Rejected: 2
Expected/confirmed attendance: 70

------------------------------------------------
Student        Matric No.     Location    Action
------------------------------------------------
John Doe       CSC/001        ✓ Inside    Approve
Mary Jane      CSC/002        ✓ Inside    Approve
Peter X        CSC/003        ✗ Outside   Reject
David K        CSC/004        ✓ Inside    Approve
```

The dashboard should update in real time without requiring the lecturer to refresh the page.

---

# 94. Lecturer Verification and Manual Admission

The lecturer can verify students before starting the examination.

Possible actions:

- Approve
- Reject
- Remove/discharge
- View location status
- View join time
- View student details
- Re-check location
- Manually admit where institution policy permits

This provides an additional human verification layer beyond automated location checks.

For example, if a student's location is suspicious or outside the permitted area, the lecturer can contact the student verbally.

If the student cannot be verified, the lecturer can reject the admission request.

---

# 95. Rejection / Discharge Behavior

If the lecturer rejects a student's request before the exam:

The student should see:

> **Your request to join this examination has been rejected by the lecturer. Please contact your lecturer if you believe this was an error.**

The student must not receive the examination questions.

The rejection event should be logged.

Possible reasons can include:

- Outside examination venue
- Identity could not be verified
- Student not authorized
- Duplicate account
- Lecturer decision
- Suspicious activity

---

# 96. Venue Attendance Model

The platform does not require direct access to the university's official student database.

Instead, eligibility can be determined through:

1. Student account
2. Exam link
3. Examination rules acceptance
4. Location verification
5. Lecturer verification/approval

This allows students from different institutions, departments, or locations to use the platform.

The lecturer controls who is admitted to each particular examination.

---

# 97. Lecturer-Controlled Absolute Exam Start

The lecturer should be able to prepare the examination before the actual start.

The lecturer configures:

- Questions
- Duration
- Venue
- Location radius
- Students/participants
- Rules
- Calculator
- Security settings
- Minimum submission time
- Other exam options

Students can join the waiting room before the examination begins.

The lecturer then clicks:

**START EXAM**

The backend records the exact official start timestamp.

Example:

```text
Lecturer clicks START at:

10:00:00

Server records:

exam_start_time = 10:00:00
```

The server then signals all approved students.

---

# 98. Absolute Start Time

The recommended timing model is an **absolute shared start time**, rather than giving each student an independent duration starting whenever they personally click Start.

Example:

```text
Lecturer starts:
10:00 AM

Exam duration:
30 minutes

Official deadline:
10:30 AM
```

All approved students share the same official examination deadline.

A student who starts loading at 10:02 does not receive an additional two minutes.

A student who joins late may have less remaining time.

This model is intended to reproduce a physical examination hall where the lecturer says:

> "Start."

and everyone begins at approximately the same time.

---

# 99. Exam Start Synchronization

The lecturer's browser must not be the authoritative source of the examination start time.

The correct flow is:

```text
Lecturer clicks START
       ↓
Go backend receives request
       ↓
Server records official start time
       ↓
Server changes exam status to ACTIVE
       ↓
Real-time event sent to approved students
       ↓
Student examination interface opens
```

The server's clock is authoritative.

This prevents students from manipulating their device clocks to obtain extra time.

---

# 100. Examination Countdown

Once the examination starts, every approved student's PWA displays the remaining official time.

Example:

```text
CSC 401

TIME REMAINING
29:57

Question 1 of 50
```

The countdown is based on the server-authorized deadline.

The client may display a local countdown for smooth user experience, but the server remains authoritative for final timing decisions.

---

# 101. One-Question-at-a-Time Interface

The student interface should display one question at a time by default.

Example:

```text
┌──────────────────────────────────┐
│ CSC 401                           │
│ Time Remaining: 28:42             │
│                                  │
│ Question 1 of 50                 │
│                                  │
│ What is an operating system?     │
│                                  │
│ ○ A. Application software        │
│ ○ B. System software             │
│ ○ C. Database software           │
│ ○ D. Network cable               │
│                                  │
│ [ BACK ]             [ NEXT ]    │
└──────────────────────────────────┘
```

Students can:

- Select an answer
- Move to the next question
- Move back to a previous question
- Review/change answers before submission
- See current question number
- See remaining time

The lecturer can configure whether students are allowed to navigate backward.

---

# 102. Answer Persistence

Selecting an answer must immediately update the local examination state.

Moving from Question 1 to Question 2 must not cause Question 1 to be lost.

Example:

```text
Question 1
Answer selected
      ↓
Save locally
      ↓
Next
      ↓
Question 2
```

The system should also synchronize changes with the server whenever connectivity allows.

---

# 103. Absolute Deadline Rule

The final student deadline should be calculated using:

```text
student_deadline =
minimum(
    official_exam_start + configured_duration,
    lecturer_configured_exam_end
)
```

For the standard absolute-start model:

```text
Start: 10:00
Duration: 30 minutes
Deadline: 10:30
```

If the lecturer also sets an absolute closing time earlier than that duration would allow, the earlier closing time wins.

This prevents late joiners from extending beyond the lecturer's intended examination window.

---

# 104. Recommended Join Window

The lecturer should be able to define when students are allowed to enter the waiting room.

Example:

```text
Join opens: 9:30 AM
Exam starts: 10:00 AM
Exam ends: 10:30 AM
```

Students can arrive and be verified before 10:00.

The lecturer can optionally stop new admission once the exam begins.

---

# 105. Late Students

The lecturer should have configurable late-entry rules.

Possible settings:

- No late entry
- Allow late entry before a specified time
- Allow lecturer-approved late entry
- Allow late entry but no extra time

Under the absolute-start model, a late student does not receive additional time.

Example:

```text
Exam starts: 10:00
Exam ends: 10:30

Student joins at 10:15
Remaining time: 15 minutes
```

---

# 106. Final Recommended Student Flow

The complete student journey is:

```text
SHARED EXAM LINK
       ↓
OPEN PWA
       ↓
LOGIN / IDENTIFY
       ↓
ACCEPT RULES
       ↓
LOCATION CHECK
       ↓
JOIN REQUEST
       ↓
LECTURER SEES STUDENT
       ↓
LECTURER APPROVES
       ↓
WAITING ROOM
       ↓
LECTURER CLICKS START
       ↓
SERVER RECORDS OFFICIAL START
       ↓
QUESTION 1 APPEARS
       ↓
ONE QUESTION AT A TIME
       ↓
NEXT / BACK
       ↓
ANSWERS SAVED LOCALLY
       ↓
ANSWERS SYNCHRONIZED
       ↓
TIME REACHES DEADLINE
       ↓
EXAM LOCKED
       ↓
AUTO-SUBMIT
       ↓
SERVER CONFIRMS SUBMISSION
       ↓
RESULT / GRADING
```

---

# 107. Updated Product Principle

The platform should behave like a **digital examination hall**, not simply a normal online quiz website.

The lecturer controls:

- Who enters
- Where they must be
- When the examination starts
- How long it lasts
- What students can use
- What happens when technical problems occur
- Who qualifies for retakes
- When results are released

Students receive:

- A shared exam link
- A secure waiting room
- Location verification
- A synchronized start
- A controlled examination interface
- Offline resilience
- Automatic answer saving
- Automatic synchronization
- Reliable submission


# 108. Benchmark-Inspired Feature Set

The platform should incorporate proven ideas observed in established online examination systems, while implementing its own architecture and workflow. This is feature benchmarking, not copying proprietary code or designs.

Reference systems reviewed:
- Exam.net — secure browser lockdown, online/offline exams, auto-marking, manual marking and monitoring.
- Safe Exam Browser (SEB) — kiosk/lockdown architecture for Windows, macOS and iOS.
- ClassMarker — exam links, question banks, random selection, automatic/manual grading, results, statistics and spreadsheet exports.
- ProProfs Quiz Maker — question/answer shuffling, question pools, timed exams, tab-switch controls, copy/print restrictions, ID collection, proctoring and automated grading.

# 109. Secure Browser / Lockdown Strategy

The core examination system remains a PWA/web application, but it should support an optional secure lockdown-browser mode.

The lockdown layer should load the same examination web application rather than requiring a separate examination backend.

```text
                    EXAM BACKEND
                         |
                         v
                 Secure Exam Web App
                         |
              +----------+----------+
              |                     |
              v                     v
       Normal PWA/Browser     Secure Exam Client
              |                     |
       Accessibility          Lockdown/Kiosk
              |                     |
              +----------+----------+
                         |
                         v
                  Same Exam Session
```

Where the operating system permits it, secure mode should provide:
- Full-screen/kiosk operation
- Restricted application switching
- Restricted unrelated websites
- Restricted navigation
- Restricted address/search bars
- Copy/paste restrictions
- Printing restrictions
- Context-menu restrictions
- Security-event logging
- Controlled exit after submission or authorized invigilator action

A normal PWA must not be described as providing the same lockdown guarantees as a dedicated kiosk client. Platform capabilities differ, especially on iOS, Android, Windows and macOS.

Security profiles:
- Standard PWA
- Enhanced Secure Mode
- Institutional High-Security Mode using supported OS/device-management controls

# 110. Exam Link and Deep-Link Entry

The exam link remains the central access mechanism.

Example:

`https://exam.example.com/join/ABC123`

The link should open the secure examination client when installed and supported, otherwise fall back to the PWA/browser unless the lecturer has explicitly selected Secure Client Required.

Flow:

```text
WhatsApp / SMS / Email
        |
     Exam Link
        |
 Secure client available?
     /                YES              NO
    |                |
Secure Client       PWA
     \              /
      +------v-----+
      Student Information
             |
       Rules Acceptance
             |
      Location Check
             |
        Waiting Room
```

# 111. Layered Anti-Cheating System

Security should use multiple independent controls.

## Identity
Collect full name, matric/student ID, department, level and lecturer-configured fields. Matric/student ID should be the primary unique identifier rather than name alone.

## Venue
Use GPS/location, configured venue coordinates, allowed radius, location accuracy and optional venue Wi-Fi/LAN validation, plus lecturer confirmation.

## Access
Use unique exam links, exam/session tokens, one-attempt enforcement, server-side attempt state, optional access codes and optional device/session binding.

## Timing
Use lecturer-controlled absolute start, server-authoritative clock, duration, absolute closing time, automatic submission and late-entry rules.

## Question security
Support question randomization, answer-option shuffling, question pools, random selection from question banks, different question sets and one-question-at-a-time display.

## Browser security
Where technically supported, restrict copy, paste, printing, context menus, text selection and unrelated navigation; detect visibility changes and fullscreen exits.

## Secure client
Where enabled, use kiosk mode, application-switching restrictions, system-shortcut restrictions, controlled navigation and controlled exit.

## Monitoring
Record join time, approval, start, location verification, visibility changes, fullscreen exits, network interruptions, sync events, submission, auto-submit reason, reconnection, device/session information and lecturer actions.

# 112. Configurable Security Profiles

### Standard
Timer, location, randomization, auto-save, submission protection and basic violation logging.

### Strict
Standard controls plus one-question-at-a-time, background/app-switch detection, fullscreen monitoring, copy/print restrictions, stronger session binding and configurable auto-submit.

### Lockdown
Secure exam client required, kiosk mode, application-switch restrictions, restricted navigation/system shortcuts and controlled exit.

The lecturer can choose:
1. Warning only
2. Warning + violation count
3. Temporary lock/wait
4. Automatic submission

# 113. Auto-Submit Security Rule

If configured, leaving the exam environment can trigger automatic submission.

```text
Student leaves exam
       |
Security event recorded
       |
Policy checked
       |
Warning OR auto-submit
       |
If auto-submit:
save answers
sync if possible
mark SUBMITTED
lock attempt
```

The server is authoritative. Re-entering with the same exam/student identity after submission must return:

> You have already submitted this examination.

# 114. Question Bank and Pooling

Lecturers can maintain reusable question banks categorized by course, topic, difficulty, type, marks, semester, level and learning objective.

An exam can randomly select questions from pools, for example:

```text
200-question bank
       |
Random selection
       |
50-question student exam
```

This reduces copying and improves retake security.

# 115. Flexible Question Types

Support:
- Multiple choice
- Multiple select
- True/false
- Short answer
- Fill in the blank
- Matching
- Ordering
- Numerical answer
- Essay/theory
- Image-based questions
- Audio/video questions
- File-upload questions

# 116. Advanced Marking System

## Automatic
MCQ, true/false, multiple select, matching, numerical and configured exact-answer questions.

Support positive marks, negative marking, partial marks and custom scoring.

## Manual
Theory/essay responses enter a lecturer grading queue. Lecturers can grade per student, per question, by section and with rubrics/comments. Total scores recalculate automatically.

# 117. Grading Queue

Student submission must be independent from heavy grading/report generation.

```text
Student submits
      |
Save immediately
      |
Mark SUBMITTED
      |
Create grading job
      |
Background worker / cron
      |
Auto-grade objective
      |
Mark job COMPLETE
```

Dashboard example:

```text
Grading Progress
Completed: 820
Pending:   180
82% complete
```

Objective questions may be graded immediately when lightweight; large reports and other heavy processing should use background jobs.

# 118. Results and Analytics

Provide:
- Present/approved/rejected/submitted/missing counts
- Average/highest/lowest score
- Pass/fail rate
- Question difficulty
- Most-selected answers
- Unanswered questions
- Time used
- Submission distribution
- Per-question/category statistics
- Violation statistics

# 119. Excel Import and Export

Lecturers can upload an Excel template containing student ID, name and other columns.

Student ID is the primary match key.

```text
Uploaded Excel
      |
Match Student ID
      |
Insert score/result
      |
Insert attendance/status
      |
Insert submission time
      |
Generate completed Excel
      |
Download .xlsx
```

CSV export should also be supported.

# 120. PDF and Printable Reports

Generate individual result sheets, class result sheets, attendance reports, submission reports, violation reports, grading reports, question analysis and final examination result sheets.

Large report generation should run in the background so it cannot block live submissions.

# 121. Offline-First Examination

Use Service Worker, IndexedDB, local encrypted/session-bound exam state, background synchronization, retry queues and conflict handling.

Exam state should distinguish:

```text
LOCAL_ONLY
SYNC_PENDING
SYNCED
SUBMITTED
SUBMISSION_CONFIRMED
```

# 122. Network and Power Failure Recovery

If the network disappears, the exam continues locally and answers keep saving. When connectivity returns, pending changes synchronize.

If the device shuts down, locally stored answers should be recovered when the student reopens the session, subject to the server's attempt and timing rules.

The lecturer should distinguish completed, in-progress, interrupted, failed synchronization, missing and technical-retake-eligible attempts.

# 123. Retake and Technical Recovery

Students who legitimately fail to complete due to device shutdown, application/browser crash, severe network interruption or lecturer-approved technical problems can be marked Retake Eligible.

Students who successfully submitted should not automatically receive another attempt.

The lecturer can create a retake session and shuffle questions/answers or generate a new question set.

# 124. Exam Availability and Scheduling

Configure:
- Join opening time
- Absolute start time
- Absolute end time
- Maximum duration
- Late-entry policy
- Maximum attempts
- Retake availability
- Result release time

Example:

```text
Join:      9:30
Start:    10:00
Duration: 30 minutes
End:      10:30
```

The server clock is authoritative.

# 125. Real-Time Lecturer Dashboard

Show:

```text
Waiting:       8
Approved:     72
Rejected:      2
In Progress:  70
Submitted:     0
Offline:       3
Violations:    4
```

Live events include student joins, location verification, approvals, rejection, offline/online state, security violations, auto-submission, normal submission and grading completion.

# 126. Feature Priority

## Must-have MVP
1. Lecturer dashboard
2. Exam creation
3. Shareable exam links
4. Student information form
5. Rules acceptance
6. Venue/location verification
7. Waiting room
8. Lecturer approval/rejection
9. Absolute lecturer-controlled start
10. Server-authoritative timer
11. Objective and theory questions
12. One-question-at-a-time interface
13. Local answer storage
14. Offline synchronization
15. Auto-submit
16. One-attempt protection
17. Automatic objective grading
18. Manual theory grading
19. Results dashboard
20. Excel/CSV export
21. PDF reports
22. Retake management
23. Audit logs

## Security enhancement
24. Question shuffling
25. Answer shuffling
26. Question pooling
27. Copy/print restrictions
28. Visibility-change detection
29. Fullscreen monitoring
30. Security violation logging
31. Configurable auto-submit policy
32. Secure examination client/lockdown mode

## Advanced
33. Proctoring
34. Webcam/microphone controls
35. Screen monitoring where legally and technically appropriate
36. Advanced analytics
37. AI-assisted theory grading, if approved
38. Multi-tenancy
39. High-availability deployment
40. Advanced background job infrastructure

# 127. Privacy, Consent and Academic Integrity

Before an exam, clearly disclose location collection, security monitoring, device/browser restrictions and any camera/microphone/screen monitoring.

Optional monitoring data should require appropriate consent and follow applicable institutional rules.

Students should have an appeal/review path for technical or security flags.

# 128. Final Product Vision

The platform should combine the strongest useful ideas from established assessment systems:

```text
LECTURER
  |
Create Exam
  |
Question Bank / Pool
  |
Configure Security
  |
Configure Venue + Time
  |
Generate Link
  |
Share Link
  |
STUDENT
  |
Open Link
  |
Enter Information
  |
Accept Rules
  |
Location Verification
  |
Waiting Room
  |
Lecturer Approval
  |
LECTURER START
  |
Server Records Official Time
  |
STUDENT EXAM
  |
One Question at a Time
  |
Local Save + Automatic Sync
  |
Security Monitoring
  |
Submit / Auto-submit
  |
BACKEND
  |
Submission Confirmed
  |
Automatic Grading
  |
Manual Theory Queue
  |
Statistics
  |
Excel / CSV / PDF
  |
Retake Management
```

The final platform should be a **secure, location-aware, offline-first digital examination hall**, rather than a basic online quiz application.


# 129. Complete Feature Coverage and Browser-Based Architecture

This section consolidates the complete feature scope discussed for the project. The system is intentionally designed around a **web/PWA-first architecture** so students do not need to install separate Android, iOS and desktop applications for the normal examination experience.

The platform should support:

- Normal browser/PWA access
- Optional stronger secure/lockdown examination client where supported
- Desktop/laptop access
- Android access
- iPhone/iPad access
- Offline-first examination
- Local answer backup
- Automatic resynchronization
- Location verification
- IP/network verification
- Attendance and lecturer approval
- Waiting room
- Absolute lecturer-controlled exam start
- Maximum examination duration
- Automatic closing
- Auto-submit
- One-attempt protection
- Question randomization
- Answer-option randomization
- Question pools
- Multiple question types
- Automatic objective grading
- Manual theory grading
- Excel import/export
- CSV export
- PDF reports
- Background processing
- Retake management
- Technical-failure recovery
- Security/audit logs
- Student review features controlled by the lecturer
- Optional advance student registration
- Anonymous/link-based joining without mandatory prior registration

The system should remain modular so additional features can be enabled later without redesigning the core examination engine.

---

# 130. Location, IP and Network Verification

Location security should use multiple signals rather than relying on GPS alone.

## GPS / Geolocation

The lecturer defines:

- Venue latitude
- Venue longitude
- Allowed radius
- Optional location accuracy requirement

Example:

```text
Exam Venue:
OAUSTECH Lecture Hall

Center:
Latitude / Longitude

Allowed Radius:
100 metres
```

A student outside the configured radius should not be allowed to enter the examination unless the lecturer explicitly overrides the restriction.

## IP Address Verification

The system should record the student's public IP address when joining and submitting.

Store:

- Join IP
- Submission IP
- Reconnection IP
- IP change events
- Timestamp
- Network-related security events

The lecturer may optionally configure:

```text
IP restriction:
OFF

or

IP restriction:
ON
Allowed IP / CIDR:
192.168.x.x
```

### Important limitation

IP address is not a replacement for physical location.

Mobile networks can use carrier NAT, changing/public shared IPs, and students on the same carrier may not have unique public addresses. Therefore:

**GPS + IP + attendance + lecturer approval**

should be treated as a layered verification system.

---

# 131. Student Registration Modes

The system should support two registration models.

## Mode A — Link-Based Quick Join

No prior account is required.

```text
Lecturer shares link
       ↓
Student opens link
       ↓
Student enters:
Name
Matric Number
Department
Level
Other required fields
       ↓
Rules
       ↓
Location verification
       ↓
Waiting room
```

This remains the default because it minimizes barriers for students.

## Mode B — Optional Advance Registration

A lecturer/institution can enable advance registration.

Students can voluntarily register their details before examination day.

At exam time:

```text
Student opens exam link
       ↓
System identifies registered student
       ↓
Pre-filled information displayed
       ↓
Student confirms details
       ↓
Location verification
       ↓
Waiting room
```

The student should still be able to correct permitted fields or request a lecturer correction.

## Excel-Based Pre-Registration

The lecturer may also upload a spreadsheet containing:

- Student ID
- Name
- Department
- Level
- Email/phone where required
- Other institution-defined fields

The system imports the roster and uses the student ID as the primary identifier.

---

# 132. Student-Side Examination Experience

The student interface should be simple and distraction-free.

```text
Exam Information
      ↓
Rules & Security Notice
      ↓
Student Verification
      ↓
Location Verification
      ↓
Waiting Room
      ↓
Lecturer Starts Exam
      ↓
Question 1
      ↓
Next
      ↓
Question 2
      ↓
...
      ↓
Final Question
      ↓
Review
      ↓
Submit
      ↓
Submission Confirmation
```

The lecturer may configure:

- One question at a time
- Back navigation
- Next navigation
- Question review
- Bookmarking
- Unanswered-question warning
- Final confirmation screen

---

# 133. Student Answer Backup and Offline Operation

Every answer should be saved locally immediately.

Recommended storage:

- IndexedDB
- Service Worker/cache for application resources
- Session-specific local data
- Encryption/protection where appropriate

Example:

```text
Student selects answer
        ↓
Save to IndexedDB
        ↓
Attempt local state updated
        ↓
Network available?
     /          \
   YES           NO
    ↓             ↓
Sync server     Keep locally
    ↓             ↓
SYNCED       SYNC_PENDING
```

When the network returns, the synchronization engine automatically sends pending changes.

---

# 134. Submission Reliability

Submission should be designed to survive temporary network failure.

```text
Student clicks SUBMIT
       ↓
Local attempt marked ready
       ↓
Try server submission
       ↓
Success?
   /        \
 YES         NO
  ↓           ↓
Confirmed   Keep pending
             ↓
        Retry automatically
```

The system must use an idempotent submission operation so repeated retries do not create duplicate submissions.

A unique attempt identifier should guarantee that one examination attempt cannot accidentally be submitted multiple times.

---

# 135. Device Shutdown and Crash Recovery

The system should continuously save answers rather than waiting for final submission.

If:

- Phone battery dies
- Laptop shuts down
- Browser crashes
- PWA closes
- Network disappears

the latest locally saved answers should remain available.

When the student returns:

```text
Recoverable attempt?
       ↓
YES
       ↓
Check server time/session state
       ↓
Check exam eligibility
       ↓
Restore local answers
       ↓
Synchronize
```

The server remains authoritative for whether the exam is still open.

---

# 136. Student Review and Post-Exam Access

After submission, student access should be controlled by a lecturer setting.

The lecturer can configure:

### Option 1 — No Review

Student sees only:

> Submission successful.

The score remains hidden.

### Option 2 — Score Only

Student sees:

> Score: 72/100

But cannot view individual questions/answers.

### Option 3 — Review Questions

Student can view the questions after the exam.

The lecturer can choose whether to reveal:

- Questions
- Student answers
- Correct answers
- Marks per question
- Lecturer comments
- Explanation

### Option 4 — Delayed Review

The lecturer can specify a future date/time when review becomes available.

This prevents students from sharing questions while another examination session is still running.

---

# 137. Student Test Archive

If enabled by the lecturer/institution, students can have a personal examination history.

Example:

```text
My Assessments

CSC 401 Mid-Semester Test
Status: Completed
Score: Hidden
Review: Available

CSC 402 Quiz
Status: Completed
Score: 82%
Review: Available
```

This should be optional and controlled by institutional policy.

---

# 138. Future Practice/Test Bank

The system can later include a separate **Practice/Test Bank**.

This must be kept distinct from the official examination engine.

Students can voluntarily access practice materials such as:

- Previous questions
- Practice questions
- Revision quizzes
- Topic-based tests
- Mock examinations
- Random practice tests

Practice tests can support:

- Unlimited attempts
- Immediate scoring
- Explanations
- Correct answers
- Progress tracking
- Difficulty selection

The lecturer can decide whether official examination questions may be reused in the practice bank.

---

# 139. Lecturer-Controlled Student Features

Every student-facing feature should have a switch.

Example:

```text
Student Review:
[ON/OFF]

Show Score:
[ON/OFF]

Show Correct Answers:
[ON/OFF]

Show Questions After Exam:
[ON/OFF]

Allow Practice:
[ON/OFF]

Allow Retake:
[ON/OFF]

Show Lecturer Feedback:
[ON/OFF]
```

This prevents the system from assuming that every lecturer wants the same examination policy.

---

# 140. Attendance and Presence Verification

The waiting room functions as the digital attendance register.

The lecturer sees:

```text
Student                  ID             Location       Status
----------------------------------------------------------------
John Doe                 CSC/001        Inside         Approved
Mary James               CSC/002        Inside         Pending
David Smith              CSC/003        Outside        Rejected
```

The lecturer can:

- Approve
- Reject
- Remove/discharge
- Search
- Filter
- Call a student's name
- Confirm identity
- Manually override where appropriate

Only approved students should be allowed into the active examination.

---

# 141. Student Removal

Before the exam starts, the lecturer can remove a student from the waiting room.

After removal:

```text
Student:
ACCESS DENIED

Reason:
Removed by examination administrator.
```

The event must be logged.

If the lecturer accidentally removes a student, the lecturer can restore the student before the exam begins, subject to the configured rules.

---

# 142. Live Exam Control

The lecturer controls the examination state:

```text
DRAFT
  ↓
SCHEDULED
  ↓
WAITING
  ↓
LIVE
  ↓
ENDING
  ↓
CLOSED
  ↓
GRADING
  ↓
RESULTS
```

The lecturer can see the number of students in each state.

The official start timestamp comes from the server, not the student's device.

---

# 143. Auto-Submit and Time Enforcement

Every student attempt has:

- `started_at`
- `duration`
- `deadline`
- `submitted_at`
- `status`

The client displays the countdown, but the server determines whether the attempt has expired.

At the deadline:

```text
Timer reaches zero
       ↓
Save local answers
       ↓
Attempt automatic submission
       ↓
Server confirms
       ↓
Attempt locked
```

If the student is offline at the exact deadline, the local client should mark the attempt as expired/ready for submission and synchronize as soon as connectivity returns. The server should apply the configured offline grace/recovery policy rather than trusting the student's device clock.

---

# 144. Security and Screenshot Limitation

The system should distinguish between **web-level restrictions** and **OS-level lockdown**.

A normal browser/PWA can:

- Detect leaving the page
- Detect visibility changes
- Request fullscreen
- Restrict copying through browser controls
- Restrict printing through application logic
- Log suspicious events

But a normal web application cannot guarantee that every operating system screenshot mechanism will be blocked.

For stronger screenshot/app-switch protection, the system should use the secure examination client and supported operating-system assessment/kiosk capabilities.

Therefore the product should never advertise:

> "100% screenshot-proof on every device."

Instead:

> "Layered examination security with stronger lockdown controls where supported."

---

# 145. Copy, Paste and Question Protection

The examination client should attempt to restrict:

- Copy
- Paste
- Cut
- Text selection
- Right-click/context menus
- Print
- Save-page operations
- Unnecessary browser navigation

Question randomization and question pools provide an additional defense because even if students communicate, they may receive different questions/order.

---

# 146. Network Security and Session Binding

Each active attempt should have a server-side session.

Store:

- Exam ID
- Student ID
- Attempt ID
- Session token
- Device/session metadata
- Join IP
- Current state
- Last synchronization timestamp
- Last activity timestamp

Suspicious changes should be logged rather than automatically treated as cheating unless the lecturer has configured such a policy.

Examples:

- Unexpected IP change
- Multiple active sessions
- Repeated reconnects
- Session token mismatch
- Attempt opened from a second device

---

# 147. Database and Concurrency Protection

Student submissions must never wait for grading, Excel generation or PDF generation.

The submission endpoint should perform only critical operations:

```text
Validate attempt
      ↓
Validate session
      ↓
Save final answer state
      ↓
Mark SUBMITTED
      ↓
Return confirmation
```

Heavy operations go into background jobs:

```text
SUBMITTED
    ↓
Grading Job
    ↓
Excel Job
    ↓
PDF Job
    ↓
Analytics Job
    ↓
Notification Job
```

This architecture allows many students to submit at approximately the same time without forcing every request to perform expensive processing.

---

# 148. Background Job and Cron Architecture

Cron can be used for non-urgent processing in the first deployment.

Examples:

- Auto-grading batches
- Excel generation
- PDF generation
- Analytics
- Email notifications
- Cleanup
- Expired-session processing
- Retry of failed synchronization jobs

Urgent operations should remain synchronous:

- Join
- Location verification
- Attendance approval
- Answer save
- Submission
- Exam start state

The system should later be able to replace MySQL-backed jobs/Cron with Redis or another queue without changing the examination logic.

---

# 149. Excel Result Processing

The Excel system should support both directions.

## Import

```text
Lecturer Excel
     ↓
Validate columns
     ↓
Validate student IDs
     ↓
Detect duplicates/errors
     ↓
Import roster
```

## Export

```text
Exam Results
     ↓
Match Student ID
     ↓
Fill configured columns
     ↓
Preserve lecturer template
     ↓
Generate XLSX
     ↓
Download
```

Before export, the lecturer should receive a validation summary:

```text
Students matched: 97
Students unmatched: 2
Duplicate IDs: 1
Missing submissions: 3
```

This prevents silent errors.

---

# 150. Complete System Modules

The final platform should contain these major modules:

1. Public Exam Join
2. Optional Student Registration
3. Student Profile
4. Lecturer Dashboard
5. Admin Dashboard
6. Exam Builder
7. Question Bank
8. Question Pool Manager
9. Exam Scheduler
10. Waiting Room
11. Attendance Manager
12. Location Verification
13. IP/Network Verification
14. Secure Exam Interface
15. PWA/Offline Engine
16. Secure Lockdown Client Integration
17. Answer Synchronization Engine
18. Submission Engine
19. Auto-Grading Engine
20. Manual Grading Engine
21. Retake Manager
22. Results Manager
23. Excel Import/Export
24. PDF Report Generator
25. Analytics
26. Security/Audit Logs
27. Student Review
28. Practice/Test Bank
29. Notification System
30. Background Job Manager
31. Session/Device Management
32. System Settings
33. Multi-tenant/institution support for future expansion

---

# 151. Final Architecture

```text
                         USERS
                           |
          +----------------+----------------+
          |                                 |
      STUDENTS                           LECTURERS
          |                                 |
          v                                 v
   PWA / Browser                    Lecturer Dashboard
          |                                 |
          +---------------+-----------------+
                          |
                     HTTPS / API
                          |
                    PHP Backend
                          |
        +-----------------+------------------+
        |                 |                  |
        v                 v                  v
     MySQL            Job Queue          File Storage
        |                 |                  |
        |                 v                  |
        |          Cron / Workers            |
        |                 |                  |
        +-----------------+------------------+
                          |
                     Exam Engine
                          |
        +-----------------+------------------+
        |                 |                  |
        v                 v                  v
 Location/IP        Grading Engine      Report Engine
 Verification          |                  |
                        |            Excel/PDF/CSV
                        |
                 Results/Analytics

        Optional Secure Layer
                 |
                 v
          Secure Exam Client
                 |
        OS/Kiosk Restrictions
```

The normal student experience remains web/PWA-based, while the secure client is an optional high-security layer. This avoids requiring separate Android/iOS/desktop application development for the core product.

---

# 152. Product Principle

The project should follow five principles:

1. **Web-first** — students can join from a link without prior installation.
2. **Offline-first** — temporary network failure must not immediately destroy an attempt.
3. **Server-authoritative** — timing, submission, eligibility and final state are controlled by the server.
4. **Layered security** — location, IP, session, timing, question randomization, browser controls and optional lockdown work together.
5. **Lecturer-controlled features** — lecturers decide what students can see and what security/retake/review policies apply.

The result is not simply an online quiz.

It is a **location-aware, offline-first, secure digital examination platform with lecturer-controlled admission, examination, grading, reporting and student review**.
