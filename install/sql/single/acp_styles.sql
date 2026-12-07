CREATE TABLE `acp_styles` (
  `id` int(32) NOT NULL auto_increment,
  `path` varchar(64) default NULL,
  `install` int(32) default NULL,
  `active` int(32) default NULL,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

INSERT INTO `acp_styles` VALUES (1, 'v3-default', 1, 1);
