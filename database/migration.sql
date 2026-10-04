ALTER TABLE `paper_rolls` ADD COLUMN `type_of_paper` ENUM('Natural', 'Golden', 'White') NULL AFTER `gross_weight`;
