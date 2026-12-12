# VoteSphere — DSA Practical Voting System

A college-project demonstration built with PHP 8+, MySQL/MariaDB, HTML, CSS and JavaScript.
It includes Admin, Candidate and Voter roles, election management, candidate approval, one vote per voter per election, result publication, and a DSA Lab mapping to all four practical phases.

## Requirements
- XAMPP (Apache + MySQL)
- PHP 8+
- A browser

## Setup
1. Copy the `VoteSphere` folder to `C:\xampp\htdocs\`.
2. Start Apache and MySQL from XAMPP.
3. Open `http://localhost/phpmyadmin`.
4. Import `database/votesphere.sql`.
5. Open `http://localhost/VoteSphere/`.
6. Register the first account. To make it the administrator, open phpMyAdmin > `votesphere` > `users`, find that account, and change its `role` value to `admin`. Log out and log back in.
7. Register more accounts as Voter or Candidate. Candidate registrations must be approved by the admin before they appear in elections.

## Database configuration
Defaults are in `config.php`: host `localhost`, database `votesphere`, user `root`, blank password. Change these if your MySQL setup differs.

## Important security note
This is a student practical/demo, not a certified election platform. Use only for local testing with sample data. For real elections, use professional security review, stronger identity verification, audit controls, independent testing, and a threat model. Do not expose this demo to the public internet.

## Phase mapping
- Phase 1: `includes/DSA.php` — linked list, stack, queue, expression handling.
- Phase 2: `includes/DSA.php` — binary search tree and traversals, graph adjacency list and BFS.
- Phase 3: `includes/DSA.php` and `search.php` — linear/binary search and insertion sort used in candidate listing.
- Phase 4: `includes/DSA.php` — greedy activity-selection demonstration integrated into `dsa_lab.php`.

## Roles
- Admin: create/open/close elections, approve candidates, view election statistics, publish results.
- Candidate: maintain profile and see elections they are approved for.
- Voter: view open elections, cast one vote per election, view published results.