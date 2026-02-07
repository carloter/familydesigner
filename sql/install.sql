CREATE TABLE IF NOT EXISTS `ps_familydesigner_cart` (
  `id_cart` INT UNSIGNED NOT NULL,
  `config_json` MEDIUMTEXT NOT NULL,
  `date_upd` DATETIME NOT NULL,
  PRIMARY KEY (`id_cart`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `ps_familydesigner_order` (
  `id_order` INT UNSIGNED NOT NULL,
  `id_cart` INT UNSIGNED NOT NULL,
  `final_png_path` VARCHAR(255) DEFAULT NULL,
  `date_add` DATETIME NOT NULL,
  PRIMARY KEY (`id_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `ps_familydesigner_product` (
  `id_product` INT UNSIGNED NOT NULL,
  `theme` VARCHAR(64) NOT NULL DEFAULT 'fantasy01',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `date_upd` DATETIME NOT NULL,
  PRIMARY KEY (`id_product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;