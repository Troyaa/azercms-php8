CREATE TABLE `shouts` (
  `id` int(32) NOT NULL auto_increment,
  `author` varchar(64) default NULL,
  `body` longtext,
  `date` varchar(64) default NULL,
  PRIMARY KEY  (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;
