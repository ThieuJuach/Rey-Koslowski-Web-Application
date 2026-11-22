-- ---------------------------------------------------------------------------
-- v5: Refugee Student Support Program
--
-- Adds the two lists the page is built from - the Campus Support Group and the
-- helpful-information links - and seeds the page's prose into `pages`, where
-- the admin editor reads and writes it.
--
-- Safe to run more than once. The tables use CREATE TABLE IF NOT EXISTS, and
-- every seed row is inserted only when an identical one is absent, so a second
-- run cannot duplicate a row or undo an edit made in the admin since the first.
--
-- Apply in phpMyAdmin: select the database, open the SQL tab, paste, run.
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `refugee_support_members` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `role` VARCHAR(200) DEFAULT NULL,
  `profile_url` VARCHAR(500) DEFAULT NULL,
  `display_order` INT DEFAULT 0,
  `is_visible` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Matches how the list is read: visible rows in display order.
  KEY `idx_rsm_visible_order` (`is_visible`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `refugee_support_resources` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(300) NOT NULL,
  `url` VARCHAR(500) NOT NULL,
  `display_order` INT DEFAULT 0,
  `is_visible` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_rsr_visible_order` (`is_visible`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -- Page prose -------------------------------------------------------------
-- slug is UNIQUE, so ON DUPLICATE KEY leaves an existing row untouched: a
-- second run will not overwrite wording the client has since changed.
INSERT INTO `pages` (`slug`, `title`, `content`) VALUES
  ('refugee-student-support', 'Refugee Student Support Program', 'The Refugee Student Support Program is intended for New York State residents who are refugees resettled in New York State through the US Refugee Admissions Program, Special Immigrant Visa (SIV) holders, who assisted US forces in Afghanistan and Iraq, and their family members who received legal permanent resident status and successful asylum applicants who have received refugee status as asylees.')
  ON DUPLICATE KEY UPDATE `slug` = `slug`;
INSERT INTO `pages` (`slug`, `title`, `content`) VALUES
  ('refugee-support-barriers', 'Barriers refugee students face', 'Refugee students face a distinct set of barriers to higher education:

<ul>
<li><strong>Cost concerns</strong>, often based on misperceptions about SUNY tuition policies and available state and federal aid.</li>
<li><strong>Documentation gaps</strong>, including missing or hard-to-obtain identity documents, immigration paperwork, and academic transcripts from their countries of origin.</li>
<li><strong>Immigration status complications</strong> that can slow down or complicate the admissions and aid process.</li>
<li><strong>Limited family and community support networks</strong>, since refugees often arrive without the extended family ties that help other immigrants navigate housing, employment, and education systems.</li>
</ul>')
  ON DUPLICATE KEY UPDATE `slug` = `slug`;
INSERT INTO `pages` (`slug`, `title`, `content`) VALUES
  ('refugee-support-program', 'What the program does', 'Members of the program''s Campus Support Group coordinate outreach, admissions and financial aid navigation, and referrals to academic advising, university housing, and other services as needed. We also help students with adjusting to the US college classroom experience, learning to research and write college-level papers and, if needed, getting additional intensive English-language courses.

The program''s Advisory Board is composed of alumni and community members, many with refugee backgrounds themselves, providing oversight, mentorship, and career coaching.')
  ON DUPLICATE KEY UPDATE `slug` = `slug`;

-- -- Campus Support Group ---------------------------------------------------
INSERT INTO `refugee_support_members` (`name`, `role`, `profile_url`, `display_order`)
SELECT 'Rey Koslowski', 'Political Science, CSG Coordinator', 'https://www.albany.edu/rockefeller/faculty/rey-koslowski', 0
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_members` WHERE `name` = 'Rey Koslowski'
  );
INSERT INTO `refugee_support_members` (`name`, `role`, `profile_url`, `display_order`)
SELECT 'Jim Curley', 'Admissions', 'https://www.albany.edu/student-affairs-enrollment/faculty/jim-curley', 1
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_members` WHERE `name` = 'Jim Curley'
  );
INSERT INTO `refugee_support_members` (`name`, `role`, `profile_url`, `display_order`)
SELECT 'Sheena Loughlin', 'Business School Academic Programs', 'https://www.albany.edu/business/faculty/sheena-loughlin', 2
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_members` WHERE `name` = 'Sheena Loughlin'
  );
INSERT INTO `refugee_support_members` (`name`, `role`, `profile_url`, `display_order`)
SELECT 'Ekow King', 'Student Affairs', 'https://www.albany.edu/student-affairs-enrollment/faculty/d-ekow-king', 3
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_members` WHERE `name` = 'Ekow King'
  );
INSERT INTO `refugee_support_members` (`name`, `role`, `profile_url`, `display_order`)
SELECT 'Luke Rumsey', 'Community Relations', 'https://www.albany.edu/government-relations/our-staff/luke-rumsey', 4
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_members` WHERE `name` = 'Luke Rumsey'
  );
INSERT INTO `refugee_support_members` (`name`, `role`, `profile_url`, `display_order`)
SELECT 'Meryl Schwalb', 'Financial Aid', 'https://www.linkedin.com/in/meryl-schwalb-0312a27', 5
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_members` WHERE `name` = 'Meryl Schwalb'
  );
INSERT INTO `refugee_support_members` (`name`, `role`, `profile_url`, `display_order`)
SELECT 'Kristin Swaney', 'Academic Advising', 'https://www.albany.edu/academic-advising/faculty/kristen-swaney', 6
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_members` WHERE `name` = 'Kristin Swaney'
  );

-- -- Helpful information ----------------------------------------------------
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'Refugees and Displaced Individuals, SUNY', 'https://system.suny.edu/global/refugees-displace-persons/', 0
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://system.suny.edu/global/refugees-displace-persons/'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'WES Gateway Program', 'https://www.wes.org/social-impact/programming/wes-gateway-program/', 1
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.wes.org/social-impact/programming/wes-gateway-program/'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'Undergraduate Admissions, University at Albany', 'https://www.albany.edu/admissions', 2
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.albany.edu/admissions'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'HVCC - UAlbany Dual Admission program', 'https://www.albany.edu/admissions/dual-admission-hvcc', 3
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.albany.edu/admissions/dual-admission-hvcc'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'University at Albany Tuition and Fees', 'https://www.albany.edu/cost-aid/tuition-fees/undergraduate-students', 4
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.albany.edu/cost-aid/tuition-fees/undergraduate-students'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'UAlbany Scholarships', 'https://www.albany.edu/admissions/scholarships-aid', 5
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.albany.edu/admissions/scholarships-aid'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'Federal Financial Aid', 'https://studentaid.gov', 6
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://studentaid.gov'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'FAFSA', 'https://studentaid.gov/h/apply-for-aid/fafsa', 7
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://studentaid.gov/h/apply-for-aid/fafsa'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'New York State Higher Education Services Corporation (HESC)', 'https://hesc.ny.gov', 8
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://hesc.ny.gov'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'Tuition Assistance Program (TAP)', 'https://hesc.ny.gov/find-aid/nys-grants-scholarships/tuition-assistance-program-tap', 9
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://hesc.ny.gov/find-aid/nys-grants-scholarships/tuition-assistance-program-tap'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'Ability-to-Benefit (ATB) Test', 'https://www.nysed.gov/college-university-evaluation/ability-benefit-atb-testing-requirements-state-financial-aid', 10
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.nysed.gov/college-university-evaluation/ability-benefit-atb-testing-requirements-state-financial-aid'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'SUNY Reconnect at HVCC', 'https://www.hvcc.edu/admissions/freecc.html', 11
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.hvcc.edu/admissions/freecc.html'
  );
INSERT INTO `refugee_support_resources` (`title`, `url`, `display_order`)
SELECT 'Capital District Educational Opportunity Center (EOC)', 'https://www.hvcc.edu/programs/eoc/index.html', 12
  FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `refugee_support_resources` WHERE `url` = 'https://www.hvcc.edu/programs/eoc/index.html'
  );

-- ---------------------------------------------------------------------------
-- Verification: expect 3 prose rows, 7 members, 13 resources.
-- ---------------------------------------------------------------------------
SELECT 'prose rows' AS item, COUNT(*) AS n FROM `pages`
 WHERE `slug` IN ('refugee-student-support', 'refugee-support-barriers', 'refugee-support-program')
UNION ALL SELECT 'support group members', COUNT(*) FROM `refugee_support_members`
UNION ALL SELECT 'helpful links', COUNT(*) FROM `refugee_support_resources`;
