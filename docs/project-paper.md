**IT Helpdesk / Ticketing System for a Small Company**

   
  College of Computer and Information Sciences  
   Polytechnic University of the Philippines	

In partial fulfillment for the course  
COMP 018 \- Database Administration

BSIT 3-5  
> > > > > >         ***Proponents***  
> > > > > >   
Beros, Jose Myrson  
Cardona, Miguel  
Flores, Hannah Lauren  
Hernandez, Harold Benedict  
Panganiban, Lester

# **Project Overview**

#### **Background and Problem**

A small company often has no dedicated helpdesk software. Employees report a broken laptop, a locked account, or a dead network port by chat, email, or by walking over to whoever handles IT. Some requests get forgotten, nobody can see who is working on what, and nobody can say how long a request has been waiting. Equipment is tracked the same loosely way, so the company cannot easily tell which devices keep failing or whether a failing device is still under warranty.

These are data problems. Information on the events exists  (who reported the issue, how urgent it was, who took it, what happened next, which device was involved), but they are scattered or never written down. Without a structured record, simple questions such as “which tickets are late?” or “which technician has the lightest load?”, need manual searching.

#### **Purpose**

This project designs a relational database in MySQL for the IT helpdesk of a small company. The database stores users, departments, tickets, and equipment, and it records each ticket’s due date, status, and history. The goal is to make ticket status, deadlines, technician workload, and repeated equipment failures answerable with queries. This semester’s deliverable is the design (the overview, business rules, ERD, and data dictionary) and a working system built on that design, using HTML, CSS, JavaScript, and PHP on top of the MySQL database.

### **Objectives**

1. Store each user with one role (Employee, Technician, or Admin) and one department.  
2. Record which ticket categories each Technician is qualified to handle.  
3. Record each ticket with a title, description, category, priority, creator, and, once known, an assigned Technician and a related piece of equipment.  
4. Set each ticket’s due date automatically from its priority, and classify unresolved tickets as On Track, At Risk, or Breached.  
5. Keep a history of status changes and comments for every ticket.  
6. Record each piece of equipment with its serial number, status, warranty expiry date, and current holder.  
7. Answer routine reporting questions with SQL: the ticket list, Technician workload, equipment with recurring problems, and tickets that took longer than average.

### **Stakeholders**

Multiple parties receive a direct benefit and contribution to the system in pursuit. These parties are as follows:

* To the employees, who report problems and wait for them to be fixed, the system gives a ticket for every request. They can check its status and due date instead of asking IT in person.  
* To the technicians, who work the tickets, the system gives a list of what is assigned to them with each ticket’s priority and due date. Comments and status changes stay on the ticket, so the next person sees what has already been tried.  
* To the IT administrator, who assigns tickets and manages users and equipment, the system shows each technician’s open workload, which tickets are at risk or breached, and which equipment keeps generating tickets.  
* To the company’s management, who decide how much to spend on IT, the system provides resolution times and a list of devices with repeated problems still under warranty. That information supports repair, claim, and replacement decisions.

### **Core Database Features**

The database has eight tables: departments, users, categories, priorities, technician\_skills, equipment, tickets, and ticket\_updates. Primary keys, foreign keys, NOT NULL, UNIQUE, and CHECK constraints protect the data directly. CHECK constraints limit user roles, ticket status, and equipment status to their allowed values. UNIQUE constraints cover usernames, emails, and equipment serial numbers. The technician\_skills table links Technicians to categories, and its composite primary key prevents the same qualification from being recorded twice.

Each priority stores a resolution target in hours. A BEFORE INSERT trigger on tickets (`trg_tickets_bi`) reads that target and sets the ticket’s due date when the ticket is created. A view, `v_ticket_sla`, compares the current time with each ticket’s due date and reports On Track, At Risk, or Breached for unresolved tickets and Met or Breached for resolved ones, along with overdue hours. Two stored procedures (`sp_assign_ticket` and `sp_update_ticket_status`) encapsulate ticket assignment and step-by-step status transitions inside atomic transactions.

The reporting queries cover the following:

* Inner and outer joins across tickets, users, categories, and priorities, for the ticket list and Technician workload (including Technicians with zero open tickets).  
* Set operations (`INTERSECT`, `UNION`, and `EXCEPT`) for recurring equipment still under warranty (claim candidates), active equipment needing attention (Under Repair or expired warranty), and recurring equipment whose warranty has already expired (replacement candidates).  
* Subqueries returning tickets whose resolution time is above the average and per-equipment 90-day ticket counts.

### **Scope and Limitations**

The project covers the database design for ticket tracking, Technician qualifications, due-date monitoring, equipment records, stored procedures, and the reports listed above.

Several things are left out on purpose. Core ticket workflow rules (step-by-step status order, locking resolved tickets on status changes/assignments, and verifying active, qualified Technicians) are enforced in the database via stored procedures (`sp_assign_ticket`, `sp_update_ticket_status`), while session/role permissions, plain comment locking, and retired equipment rules are enforced by the PHP application (defense-in-depth). Assignment is manual, and no automatic matching of tickets to Technicians is built. A resolved ticket is final and cannot be reopened. If the problem returns, a new ticket is filed. Equipment stores only its current holder, so past custody is not kept. There is no audit log beyond the status changes and comments in ticket\_updates. Due dates use plain clock time, with no business hours or holidays, and only a resolution target is tracked, not a first-response target. Email notifications, file attachments, and chat are out of scope.

### **Business Rules**

The rules below split into two groups. BR1 to BR15 live in schema constraints, triggers, views, and reporting queries and hold no matter which application touches the data. BR16 to BR19 describe workflow and permissions: BR16–BR18 are enforced in the database by stored procedures (`sp_assign_ticket` and `sp_update_ticket_status`) alongside PHP role/session guards, while BR19 is enforced by the PHP application. That split follows defense-in-depth: the database guards data integrity and core ticket workflow transitions, and the application guards user roles, UI state, and equipment custody rules.

#### **Users and departments**

| ID | Rule | Enforced by |
| :---- | :---- | :---- |
| BR1 | Each user has exactly one role: Employee, Technician, or Admin. | CHECK on users.role |
| BR2 | Each user belongs to one department. | NOT NULL foreign key to departments |
| BR3 | Usernames and email addresses are unique. | UNIQUE constraints |
| BR4 | Users are deactivated, never deleted. Rows referenced by tickets or equipment cannot be removed. | users.is\_active, ON DELETE RESTRICT on all foreign keys |

#### **Technician qualifications**

| ID | Rule | Enforced by |
| :---- | :---- | :---- |
| BR5 | A Technician may be qualified for any number of categories, and a category may have any number of qualified Technicians. A qualification is recorded once per Technician and category. | technician\_skills (composite primary key, foreign keys to users and categories) |

#### **Tickets**

| ID | Rule | Enforced by |
| :---- | :---- | :---- |
| BR6 | A ticket requires a title, description, category, priority, and creator. Category and priority must come from their lookup tables. Categories are Hardware, Software, Network, Account Access, and Other. Priorities are Low, Medium, High, and Urgent. | NOT NULL, foreign keys to categories, priorities, and users |
| BR7 | Ticket status is Open, In Progress, Resolved. A new ticket starts as Open. | CHECK on tickets.status, DEFAULT ‘Open’ |
| BR8 | A ticket may have one assigned user and one related piece of equipment. Both are optional. | Nullable foreign keys assigned\_to and equipment\_id |
| BR9 | Every status change and comment on a ticket is recorded with the old status, new status, user, and time. Plain comments leave both status fields empty. | ticket\_updates table, rows written by the application |

#### **Due dates**

| ID | Rule | Enforced by |
| :---- | :---- | :---- |
| BR10 | Each priority has one resolution target, in hours. | priorities.resolution\_hours, CHECK greater than 0 |
| BR11 | A ticket’s due date is its creation time plus the resolution target of its priority, set when the ticket is created. | BEFORE INSERT trigger trg\_tickets\_bi |
| BR12 | An unresolved ticket is At Risk when less than 20% of its target time remains and Breached once the due date has passed. Otherwise it is On Track. A resolved ticket is Met if resolved on or before the due date and Breached if later. Overdue hours are the hours past the due date, up to now or up to resolution. | View v\_ticket\_sla |

#### **Equipment**

| ID | Rule | Enforced by |
| :---- | :---- | :---- |
| BR13 | Each piece of equipment has a unique serial number and one status: In Stock, Assigned, Under Repair, or Retired. | UNIQUE on serial\_number, CHECK on equipment.status |
| BR14 | A piece of equipment has at most one current holder. Past holders are not kept. | Nullable foreign key assigned\_user\_id |
| BR15 | Equipment has a recurring issue when three or more tickets reference it within 90 days. | Reporting query (INTERSECT with equipment still under warranty) |

#### **Stored procedure and application rules**

| ID | Rule | Enforced by |
| :---- | :---- | :---- |
| BR16 | Status moves in this order: Open, In Progress, Resolved. Resolved is final, and a resolved ticket cannot be reopened. resolved\_at is set when a ticket becomes Resolved and is not changed afterward. | Stored procedure `sp_update_ticket_status` + Application |
| BR17 | Only an Admin assigns tickets, and only to an active Technician who is qualified for the ticket’s category. An Admin adds a missing qualification before assigning. | Stored procedure `sp_assign_ticket` (using `technician_skills`) + Application (`Admin` role check) |
| BR18 | A resolved ticket cannot be edited. | Stored procedures `sp_update_ticket_status` / `sp_assign_ticket` + Application (comment lock & UI) |
| BR19 | Retired equipment cannot be given to a user or linked to a new ticket. | Application |

# **Entity Relationship Diagram**

![Entity Relationship Diagram](erd.png)

# **Data Dictionary**

### **departments (lookup)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| department\_id | INT | PK | No | AUTO\_INCREMENT | Unique department ID |
| department\_name | VARCHAR(100) |  | No | UNIQUE | Name of the department |

### **categories (lookup)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| category\_id | INT | PK | No | AUTO\_INCREMENT | Unique category ID |
| category\_name | VARCHAR(50) |  | No | UNIQUE | Hardware, Software, Network, Account Access, Other |

### **priorities (lookup and configuration)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| priority\_id | INT | PK | No | AUTO\_INCREMENT | Unique priority ID |
| priority\_name | VARCHAR(20) |  | No | UNIQUE | Low, Medium, High, Urgent |
| resolution\_hours | INT |  | No | CHECK (resolution\_hours \> 0\) | Hours allowed to resolve a ticket of this priority (BR10) |

### **technician\_skills (junction)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| user\_id | INT | PK, FK → users | No |  | The Technician (BR5) |
| category\_id | INT | PK, FK → categories | No |  | A category the Technician is qualified to handle (BR5) |
| added\_at | TIMESTAMP |  | No | DEFAULT CURRENT\_TIMESTAMP | When the qualification was recorded |

### **users (master)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| user\_id | INT | PK | No | AUTO\_INCREMENT | Unique user ID |
| department\_id | INT | FK → departments | No |  | Department the user belongs to |
| username | VARCHAR(50) |  | No | UNIQUE | Login name |
| email | VARCHAR(100) |  | No | UNIQUE | Email address |
| password\_hash | VARCHAR(255) |  | No |  | Hashed password, never plain text |
| full\_name | VARCHAR(100) |  | No |  | Full name |
| role | VARCHAR(20) |  | No | CHECK IN (‘Employee’,’Technician’,’Admin’) | The user’s single role (BR1) |
| is\_active | BOOLEAN |  | No | DEFAULT TRUE | FALSE for deactivated users (BR4) |
| created\_at | TIMESTAMP |  | No | DEFAULT CURRENT\_TIMESTAMP | When the account was created |

### **equipment (master)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| equipment\_id | INT | PK | No | AUTO\_INCREMENT | Unique equipment ID |
| equipment\_type | VARCHAR(50) |  | No |  | Laptop, printer, router, and so on |
| brand | VARCHAR(50) |  | No |  | Manufacturer |
| model | VARCHAR(50) |  | No |  | Model name or number |
| serial\_number | VARCHAR(50) |  | No | UNIQUE | Manufacturer serial number (BR13) |
| status | VARCHAR(20) |  | No | CHECK IN (‘In Stock’,’Assigned’,’Under Repair’,’Retired’), DEFAULT ‘In Stock’ | Current equipment status (BR13) |
| warranty\_expiry | DATE |  | Yes |  | Last day of warranty, empty if unknown or none |
| assigned\_user\_id | INT | FK → users | Yes |  | Current holder, empty if not held (BR14) |

### **tickets (transaction)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| ticket\_id | INT | PK | No | AUTO\_INCREMENT | Unique ticket ID |
| title | VARCHAR(255) |  | No |  | Short summary of the issue |
| description | TEXT |  | No |  | Full description of the issue |
| category\_id | INT | FK → categories | No |  | Ticket category |
| priority\_id | INT | FK → priorities | No |  | Ticket priority |
| status | VARCHAR(20) |  | No | CHECK IN (‘Open’,’In Progress’,’Resolved’), DEFAULT ‘Open’ | Current status (BR7) |
| created\_by | INT | FK → users | No |  | User who reported the issue |
| assigned\_to | INT | FK → users | Yes |  | Technician handling the ticket, empty until assigned |
| equipment\_id | INT | FK → equipment | Yes |  | Equipment the issue concerns, empty if none |
| created\_at | TIMESTAMP |  | No | DEFAULT CURRENT\_TIMESTAMP | When the ticket was created |
| due\_at | TIMESTAMP |  | No | Set by trigger trg\_tickets\_bi | created\_at plus the priority’s resolution\_hours (BR11) |
| resolved\_at | TIMESTAMP |  | Yes |  | When the ticket became Resolved, empty if not resolved |

### **ticket\_updates (transaction)**

| Column | Type | Key | Null | Constraint / default | Description |
| :---- | :---- | :---- | :---- | :---- | :---- |
| update\_id | INT | PK | No | AUTO\_INCREMENT | Unique update ID |
| ticket\_id | INT | FK → tickets | No |  | Ticket the update belongs to |
| user\_id | INT | FK → users | No |  | User who made the update |
| old\_status | VARCHAR(20) |  | Yes | CHECK IN (‘Open’,’In Progress’,’Resolved’)  | Status before the change, empty for plain comments |
| new\_status | VARCHAR(20) |  | Yes | CHECK IN (‘Open’,’In Progress’,’Resolved’) | Status after the change, empty for plain comments |
| comment | TEXT |  | Yes |  | Comment text |
| created\_at | TIMESTAMP |  | No | DEFAULT CURRENT\_TIMESTAMP | When the update was made |

# **Problem Statements with Code and Output**

This section compiles the core SQL queries, stored procedures, trigger, and view powering the IT Helpdesk / Ticketing System. Every code block below comes directly from the project database and application files, and every output table shows real results captured from running the SQL against our sample helpdesk data.

### **Outer JOIN / Inner JOIN**

* Staff and technicians need one readable list of all support tickets showing the category, urgency level, and full name of the employee who reported each problem, sorted from newest to oldest.

```sql
SELECT
    t.ticket_id,
    t.title,
    c.category_name,
    p.priority_name,
    t.status,
    u.full_name AS created_by,
    t.created_at,
    t.due_at
FROM tickets t
INNER JOIN users      u ON u.user_id     = t.created_by
INNER JOIN categories c ON c.category_id = t.category_id
INNER JOIN priorities p ON p.priority_id = t.priority_id
ORDER BY t.created_at DESC;
```

| ticket\_id | title | category\_name | priority\_name | status | created\_by | created\_at | due\_at |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| 10 | No internet on 3rd floor | Network | Urgent | In Progress | Paolo Garcia | 2026-12-03 23:53:32 | 2026-12-04 03:53:32 |
| 6 | Trackpad unresponsive | Hardware | High | Open | Juan Dela Cruz | 2026-12-03 22:53:32 | 2026-12-04 22:53:32 |
| 11 | Request new software license | Software | Low | Open | Ana Reyes | 2026-12-03 21:53:32 | 2026-12-06 21:53:32 |
| 13 | Account locked after reset | Account Access | High | Open | Juan Dela Cruz | 2026-12-03 20:53:32 | 2026-12-04 20:53:32 |
| 14 | Monitor request for new hire | Other | Low | Open | Maria Santos | 2026-12-03 00:53:32 | 2026-12-06 00:53:32 |
| 8 | Accounting software crashes | Software | High | In Progress | Liza Mendoza | 2026-12-02 18:53:32 | 2026-12-03 18:53:32 |
| 3 | Laptop battery not charging | Hardware | Medium | In Progress | Maria Santos | 2026-12-02 08:53:32 | 2026-12-04 08:53:32 |
| 9 | Printer paper jam | Hardware | Low | Open | Paolo Garcia | 2026-12-01 12:53:32 | 2026-12-04 12:53:32 |
| 7 | Cannot log in to email | Account Access | Urgent | Resolved | Ana Reyes | 2026-11-29 00:53:32 | 2026-11-29 04:53:32 |
| 12 | VPN not connecting | Network | Medium | Resolved | Liza Mendoza | 2026-11-24 00:53:32 | 2026-11-26 00:53:32 |
| 5 | Screen flickering | Hardware | Medium | Resolved | Juan Dela Cruz | 2026-11-14 00:53:32 | 2026-11-16 00:53:32 |
| 2 | Laptop overheating | Hardware | Medium | Resolved | Maria Santos | 2026-11-04 00:53:32 | 2026-11-06 00:53:32 |
| 4 | Keyboard keys not working | Hardware | Low | Resolved | Juan Dela Cruz | 2026-10-15 00:53:32 | 2026-10-18 00:53:32 |
| 1 | Laptop will not power on | Hardware | High | Resolved | Maria Santos | 2026-10-05 00:53:32 | 2026-10-06 00:53:32 |

* Before assigning a new ticket, the IT Admin needs to see how many unresolved tickets each active technician is currently handling, including technicians who currently have zero open tickets.

```sql
SELECT
    u.user_id,
    u.full_name,
    COUNT(t.ticket_id) AS open_tickets
FROM users u
LEFT OUTER JOIN tickets t
       ON t.assigned_to = u.user_id
      AND t.status <> 'Resolved'
WHERE u.role = 'Technician'
  AND u.is_active = TRUE
GROUP BY u.user_id, u.full_name
ORDER BY open_tickets ASC, u.full_name;
```

| user\_id | full\_name | open\_tickets |
| :---- | :---- | :---- |
| 4 | Ben Cruz | 0 |
| 3 | Grace Lim | 2 |
| 2 | Rico Ramos | 2 |

* When assigning a Hardware ticket, the Admin must only see active technicians who are qualified for Hardware, along with how many open tickets each of them already has.

```sql
SELECT
    u.user_id,
    u.full_name,
    COUNT(t.ticket_id) AS open_tickets
FROM users u
INNER JOIN technician_skills s
        ON s.user_id = u.user_id
       AND s.category_id = 1
LEFT OUTER JOIN tickets t
             ON t.assigned_to = u.user_id
            AND t.status <> 'Resolved'
WHERE u.role = 'Technician'
  AND u.is_active = TRUE
GROUP BY u.user_id, u.full_name
ORDER BY open_tickets ASC, u.full_name;
```

| user\_id | full\_name | open\_tickets |
| :---- | :---- | :---- |
| 4 | Ben Cruz | 0 |
| 2 | Rico Ramos | 2 |

### **INTERSECT / UNION / EXCEPT**

* Management wants to find devices that have broken down three or more times in the last 90 days AND are still covered by warranty so the company can file a free warranty claim.

```sql
SELECT e.equipment_id, e.equipment_type, e.brand, e.model,
       e.serial_number, e.warranty_expiry
FROM equipment e
WHERE e.equipment_id IN (
    SELECT t.equipment_id
    FROM tickets t
    WHERE t.equipment_id IS NOT NULL
      AND t.created_at >= NOW() - INTERVAL 90 DAY
    GROUP BY t.equipment_id
    HAVING COUNT(*) >= 3
    INTERSECT
    SELECT e2.equipment_id
    FROM equipment e2
    WHERE e2.warranty_expiry >= CURDATE()
);
```

| equipment\_id | equipment\_type | brand | model | serial\_number | warranty\_expiry |
| :---- | :---- | :---- | :---- | :---- | :---- |
| 1 | Laptop | Lenovo | ThinkPad E14 | LNV-E14-0001 | 2027-09-30 |

* IT staff need a single combined watchlist of active equipment that requires attention, either because the device is currently Under Repair OR because its warranty has already expired (excluding Retired units).

```sql
SELECT equipment_id, equipment_type, brand, model,
       serial_number, status, warranty_expiry
FROM equipment
WHERE status = 'Under Repair'

UNION

SELECT equipment_id, equipment_type, brand, model,
       serial_number, status, warranty_expiry
FROM equipment
WHERE warranty_expiry < CURDATE()
  AND status <> 'Retired'
ORDER BY equipment_id;
```

| equipment\_id | equipment\_type | brand | model | serial\_number | status | warranty\_expiry |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| 2 | Laptop | Dell | Latitude 3420 | DEL-3420-0002 | Assigned | 2026-11-04 |
| 4 | Printer | Epson | L3210 | EPS-L3210-004 | Under Repair | 2027-03-14 |

* Management wants to identify devices that have broken down three or more times in the last 90 days EXCEPT those still under warranty, highlighting unreliable devices that should be budgeted for replacement instead of free warranty repair.

```sql
SELECT e.equipment_id, e.equipment_type, e.brand, e.model,
       e.serial_number, e.warranty_expiry
FROM equipment e
WHERE e.equipment_id IN (
    SELECT t.equipment_id
    FROM tickets t
    WHERE t.equipment_id IS NOT NULL
      AND t.created_at >= NOW() - INTERVAL 90 DAY
    GROUP BY t.equipment_id
    HAVING COUNT(*) >= 3
    EXCEPT
    SELECT e2.equipment_id
    FROM equipment e2
    WHERE e2.warranty_expiry >= CURDATE()
);
```

| equipment\_id | equipment\_type | brand | model | serial\_number | warranty\_expiry |
| :---- | :---- | :---- | :---- | :---- | :---- |
| 2 | Laptop | Dell | Latitude 3420 | DEL-3420-0002 | 2026-11-04 |

### **Subquery**

* Management wants to find which resolved tickets took longer than the overall average resolution time so they can spot bottlenecks and improve support speed.

```sql
SELECT
    t.ticket_id,
    t.title,
    ROUND(TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) / 60, 2) AS resolution_hours
FROM tickets t
WHERE t.status = 'Resolved'
  AND TIMESTAMPDIFF(MINUTE, t.created_at, t.resolved_at) > (
        SELECT AVG(TIMESTAMPDIFF(MINUTE, t2.created_at, t2.resolved_at))
        FROM tickets t2
        WHERE t2.status = 'Resolved'
  )
ORDER BY resolution_hours DESC;
```

| ticket\_id | title | resolution\_hours |
| :---- | :---- | :---- |
| 12 | VPN not connecting | 70.00 |
| 2 | Laptop overheating | 60.00 |

* On the Equipment Inventory screen, Admins and Technicians want to see every device’s current holder alongside how many tickets were filed for that device in the last 90 days, including devices with zero tickets.

```sql
SELECT e.equipment_id, e.equipment_type, e.brand, e.model, e.status,
       COALESCE(u.full_name, 'Unassigned') AS holder_name,
       (SELECT COUNT(*)
        FROM tickets t
        WHERE t.equipment_id = e.equipment_id
          AND t.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)) AS tickets_last_90d
FROM equipment e
LEFT JOIN users u ON u.user_id = e.assigned_user_id
ORDER BY e.equipment_type, e.brand, e.model;
```

| equipment\_id | equipment\_type | brand | model | status | holder\_name | tickets\_last\_90d |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| 6 | Desktop | Acer | Veriton X | Retired | Unassigned | 0 |
| 2 | Laptop | Dell | Latitude 3420 | Assigned | Juan Dela Cruz | 3 |
| 3 | Laptop | HP | ProBook 440 | Assigned | Ana Reyes | 0 |
| 7 | Laptop | Lenovo | IdeaPad 3 | Assigned | Paolo Garcia | 0 |
| 1 | Laptop | Lenovo | ThinkPad E14 | Assigned | Maria Santos | 3 |
| 4 | Printer | Epson | L3210 | Under Repair | Unassigned | 1 |
| 5 | Router | TP-Link | Archer C6 | In Stock | Unassigned | 0 |

### **Stored Procedures**

* When an Admin assigns a ticket, the system must confirm the ticket is not already resolved, confirm the chosen technician is active and qualified for that ticket’s category, assign the ticket, and record the assignment in the ticket timeline.

```sql
CREATE PROCEDURE sp_assign_ticket(
    IN p_ticket_id     INT,
    IN p_technician_id INT,
    IN p_admin_id      INT
)
BEGIN
    DECLARE v_status      VARCHAR(20);
    DECLARE v_category_id INT;
    DECLARE v_tech_name   VARCHAR(100);
    DECLARE v_qualified   INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT status, category_id
      INTO v_status, v_category_id
      FROM tickets
     WHERE ticket_id = p_ticket_id;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ticket not found.';
    END IF;
    IF v_status = 'Resolved' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Resolved tickets cannot be assigned.';
    END IF;

    SELECT full_name INTO v_tech_name
      FROM users
     WHERE user_id = p_technician_id
       AND role = 'Technician'
       AND is_active = TRUE;

    IF v_tech_name IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Technician must be active and have the Technician role.';
    END IF;

    SELECT COUNT(*) INTO v_qualified
      FROM technician_skills
     WHERE user_id = p_technician_id
       AND category_id = v_category_id;

    IF v_qualified = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Technician is not qualified for this ticket category.';
    END IF;

    START TRANSACTION;
        UPDATE tickets
           SET assigned_to = p_technician_id
         WHERE ticket_id = p_ticket_id;

        INSERT INTO ticket_updates (ticket_id, user_id, old_status, new_status, comment)
        VALUES (p_ticket_id, p_admin_id, NULL, NULL, CONCAT('Assigned to ', v_tech_name, '.'));
    COMMIT;

    SELECT t.ticket_id, t.title, t.status, u.full_name AS assigned_to
      FROM tickets t
      INNER JOIN users u ON u.user_id = t.assigned_to
     WHERE t.ticket_id = p_ticket_id;
END$$
```

```sql
CALL sp_assign_ticket(6, 4, 1);
```

| ticket\_id | title | status | assigned\_to |
| :---- | :---- | :---- | :---- |
| 6 | Trackpad unresponsive | Open | Ben Cruz |

| update\_id | ticket\_id | user\_id | old\_status | new\_status | comment | created\_at |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| 12 | 6 | 1 | NULL | NULL | Assigned to Ben Cruz. | 2026-12-04 00:53:33 |

* When work moves forward on a ticket, the system must enforce step-by-step progress (Open → In Progress → Resolved), block any edits to already-resolved tickets, stamp the completion time when resolved, and log the change in the ticket timeline.

```sql
CREATE PROCEDURE sp_update_ticket_status(
    IN p_ticket_id  INT,
    IN p_user_id    INT,
    IN p_new_status VARCHAR(20),
    IN p_comment    TEXT
)
BEGIN
    DECLARE v_old_status VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT status INTO v_old_status
      FROM tickets
     WHERE ticket_id = p_ticket_id;

    IF v_old_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ticket not found.';
    END IF;
    IF v_old_status = 'Resolved' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Resolved tickets cannot be updated.';
    END IF;

    IF NOT (
        (v_old_status = 'Open'        AND p_new_status = 'In Progress') OR
        (v_old_status = 'In Progress' AND p_new_status = 'Resolved')
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Invalid status transition. Status must move Open -> In Progress -> Resolved.';
    END IF;

    START TRANSACTION;
        IF p_new_status = 'Resolved' THEN
            UPDATE tickets
               SET status = p_new_status,
                   resolved_at = NOW()
             WHERE ticket_id = p_ticket_id;
        ELSE
            UPDATE tickets
               SET status = p_new_status
             WHERE ticket_id = p_ticket_id;
        END IF;

        INSERT INTO ticket_updates (ticket_id, user_id, old_status, new_status, comment)
        VALUES (p_ticket_id, p_user_id, v_old_status, p_new_status, NULLIF(TRIM(p_comment), ''));
    COMMIT;

    SELECT ticket_id, title, status, resolved_at
      FROM tickets
     WHERE ticket_id = p_ticket_id;
END$$
```

```sql
CALL sp_update_ticket_status(10, 2, 'Resolved', 'Replaced faulty 3rd floor switch.');
```

| ticket\_id | title | status | resolved\_at |
| :---- | :---- | :---- | :---- |
| 10 | No internet on 3rd floor | Resolved | 2026-12-04 00:53:33 |

| update\_id | ticket\_id | user\_id | old\_status | new\_status | comment | created\_at |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| 13 | 10 | 2 | In Progress | Resolved | Replaced faulty 3rd floor switch. | 2026-12-04 00:53:33 |

### **Trigger**

* Whenever a new ticket is filed, its due date must automatically equal the creation time plus the allowed resolution hours for its chosen priority (Low = 72h, Medium = 48h, High = 24h, Urgent = 4h), without requiring the web form to calculate dates.

```sql
CREATE TRIGGER trg_tickets_bi
BEFORE INSERT ON tickets
FOR EACH ROW
BEGIN
    DECLARE v_hours INT;

    SELECT resolution_hours INTO v_hours
    FROM priorities
    WHERE priority_id = NEW.priority_id;

    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = CURRENT_TIMESTAMP;
    END IF;

    SET NEW.due_at = NEW.created_at + INTERVAL v_hours HOUR;
END$$

INSERT INTO tickets (title, description, category_id, priority_id, created_by)
VALUES ('Office Wi-Fi router down', 'Main office cannot connect to wireless network.', 3, 4, 6);

SELECT ticket_id, title, priority_id, created_at, due_at
FROM tickets
WHERE ticket_id = LAST_INSERT_ID();
```

| ticket\_id | title | priority\_id | created\_at | due\_at |
| :---- | :---- | :---- | :---- | :---- |
| 15 | Office Wi-Fi router down | 4 | 2026-12-04 00:53:33 | 2026-12-04 04:53:33 |

### **Views**

* Management needs a single live status label for every ticket—Met or Breached for resolved tickets, and On Track, At Risk (less than 20% of target time left), or Breached (past due) for open tickets, along with exact overdue hours.

```sql
CREATE OR REPLACE VIEW v_ticket_sla AS
SELECT
    t.ticket_id, t.title, t.status, t.priority_id,
    t.assigned_to, t.created_at, t.due_at, t.resolved_at,
    CASE
        WHEN t.status = 'Resolved' AND t.resolved_at <= t.due_at THEN 'Met'
        WHEN t.status = 'Resolved'                               THEN 'Breached'
        WHEN NOW() > t.due_at                                    THEN 'Breached'
        WHEN TIMESTAMPDIFF(SECOND, NOW(), t.due_at)
             < 0.2 * TIMESTAMPDIFF(SECOND, t.created_at, t.due_at) THEN 'At Risk'
        ELSE 'On Track'
    END AS sla_state,
    ROUND(GREATEST(0,
        TIMESTAMPDIFF(MINUTE, t.due_at, COALESCE(t.resolved_at, NOW())) / 60
    ), 2) AS overdue_hours
FROM tickets t;

-- Query R5 (Reports > SLA Overview)
SELECT ticket_id, title, status, due_at, sla_state, overdue_hours
FROM v_ticket_sla
ORDER BY FIELD(sla_state, 'Breached', 'At Risk', 'On Track', 'Met'), due_at;
```

| ticket\_id | title | status | due\_at | sla\_state | overdue\_hours |
| :---- | :---- | :---- | :---- | :---- | :---- |
| 2 | Laptop overheating | Resolved | 2026-11-06 00:53:32 | Breached | 12.00 |
| 12 | VPN not connecting | Resolved | 2026-11-26 00:53:32 | Breached | 22.00 |
| 8 | Accounting software crashes | In Progress | 2026-12-03 18:53:32 | Breached | 6.00 |
| 3 | Laptop battery not charging | In Progress | 2026-12-04 08:53:32 | At Risk | 0.00 |
| 9 | Printer paper jam | Open | 2026-12-04 12:53:32 | At Risk | 0.00 |
| 10 | No internet on 3rd floor | In Progress | 2026-12-04 03:53:32 | On Track | 0.00 |
| 13 | Account locked after reset | Open | 2026-12-04 20:53:32 | On Track | 0.00 |
| 6 | Trackpad unresponsive | Open | 2026-12-04 22:53:32 | On Track | 0.00 |
| 14 | Monitor request for new hire | Open | 2026-12-06 00:53:32 | On Track | 0.00 |
| 11 | Request new software license | Open | 2026-12-06 21:53:32 | On Track | 0.00 |
| 1 | Laptop will not power on | Resolved | 2026-10-06 00:53:32 | Met | 0.00 |
| 4 | Keyboard keys not working | Resolved | 2026-10-18 00:53:32 | Met | 0.00 |
| 5 | Screen flickering | Resolved | 2026-11-16 00:53:32 | Met | 0.00 |
| 7 | Cannot log in to email | Resolved | 2026-11-29 04:53:32 | Met | 0.00 |

* When the IT Admin logs into the dashboard, they need a quick summary count of how many active (unresolved) tickets are currently Breached, At Risk, or On Track.

```sql
SELECT sla_state, COUNT(*) AS ticket_count
FROM v_ticket_sla
WHERE status <> 'Resolved'
GROUP BY sla_state
ORDER BY FIELD(sla_state, 'Breached', 'At Risk', 'On Track');
```

| sla\_state | ticket\_count |
| :---- | :---- |
| Breached | 1 |
| At Risk | 2 |
| On Track | 5 |

# **Implementation and Technical Notes**

* **Database Engine Compatibility:** `INTERSECT` and `EXCEPT` (used by reports R3 and R7) require **MySQL 8.0.31+** or **MariaDB 10.3+**, and enforced `CHECK` constraints require **MySQL 8.0.16+** or **MariaDB 10.2+**. XAMPP ships MariaDB 10.4+, which satisfies all requirements.
* **Seeded Priority SLA Targets (BR10):** Low = 72 hours, Medium = 48 hours, High = 24 hours, Urgent = 4 hours.
* **Least-Privilege Application Account (`database/04_security.sql`):** The `helpdesk_app` MySQL user grants `SELECT`, `INSERT`, and `UPDATE` on `it_helpdesk.*`, `DELETE` solely on `it_helpdesk.technician_skills` (for managing technician qualifications in `users/skills.php`), and narrow `EXECUTE` privileges solely on `sp_assign_ticket` and `sp_update_ticket_status` (for `tickets/assign.php` and `tickets/update.php`), with no `DROP`, `ALTER`, `CREATE`, `CREATE ROUTINE`, or `DELETE` on core tables.
* **Backup and Restore (`docs/BACKUP.md`):** Full logical backups use `mysqldump` with `--single-transaction`, `--triggers`, `--routines`, `--events`, `--add-drop-database`, `--default-character-set=utf8mb4`, and `--result-file`.