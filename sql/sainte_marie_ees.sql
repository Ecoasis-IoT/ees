-- EES admin / central database — register Sainte Marie
-- Hostinger test: select u889201362_testees, then run this.
-- Hostinger prod: select u889201362_ees_pv, then run this.
-- Local: USE ees; then run this.

INSERT INTO `tbl_site`
  (`site_name`, `db_name`, `capacity`, `location`, `commissioned`, `num_pvdb`, `main_meter`)
SELECT
  'Heritage Telfaire (Sainte Marie)', 'sainte_marie.php', '2000', '', 1, 1, 100
WHERE NOT EXISTS (
  SELECT 1 FROM `tbl_site` WHERE `db_name` IN ('sainte_marie.php', 'sainte_marie')
);

UPDATE `tbl_site` SET `site_name` = 'Heritage Telfaire (Sainte Marie)'
  WHERE `db_name` IN ('sainte_marie.php', 'sainte_marie');
