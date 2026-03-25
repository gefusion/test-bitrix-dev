CREATE TABLE IF NOT EXISTS `offgroup_bonuses` (
                                                  `ID` int(11) NOT NULL AUTO_INCREMENT,
    `EMPLOYEE_ID` int(11) NOT NULL,
    `DATE_CREATE` datetime NOT NULL,
    `AMOUNT` decimal(10,2) NOT NULL DEFAULT '0.00',
    `REASON` text NOT NULL,
    `DEAL_ID` int(11) DEFAULT NULL,
    PRIMARY KEY (`ID`),
    KEY `ix_offgroup_bonuses_employee` (`EMPLOYEE_ID`),
    KEY `ix_offgroup_bonuses_date` (`DATE_CREATE`),
    KEY `ix_offgroup_bonuses_deal` (`DEAL_ID`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;