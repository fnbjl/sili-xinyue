-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: sili
-- ------------------------------------------------------
-- Server version	8.4.13-0ubuntu0.26.04.1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `qf_access`
--

DROP TABLE IF EXISTS `qf_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_access` (
  `access_id` int NOT NULL AUTO_INCREMENT,
  `access_admin` int NOT NULL DEFAULT '0' COMMENT '用户ID',
  `access_token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT 'AccessToken',
  `access_plat` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'all' COMMENT '登录平台',
  `access_ip` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT 'IP',
  `access_status` int NOT NULL DEFAULT '0' COMMENT '状态',
  `access_createtime` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `access_updatetime` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`access_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='授权信息表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_access`
--

LOCK TABLES `qf_access` WRITE;
/*!40000 ALTER TABLE `qf_access` DISABLE KEYS */;
INSERT INTO `qf_access` VALUES (1,1,'dd40c7b37b22ceb9d9c9d4a0a4fc2cec54b0062699999dd40c7b37b22ceb9d9c9d4a0a4fc2cec54b00626','admin','104.22.21.13',1,1797421659,1797422737),(2,1,'c8762ceed74048bb76469d6df7399a38071569be100000c8762ceed74048bb76469d6df7399a38071569be','admin','104.22.17.223',1,1797437414,1797457495),(3,1,'b10f1c4080acb1b031df79a1844a856e875536e2100000b10f1c4080acb1b031df79a1844a856e875536e2','admin','162.158.166.226',1,1797445702,1797447902),(4,1,'be94fb73c8ccefef8f5f6c2752694386bace69d399999be94fb73c8ccefef8f5f6c2752694386bace69d3','admin','104.22.21.13',1,1797460035,1797460067),(5,1,'b29bb1f5a06032aebf7a43f5549af60a46820e18100000b29bb1f5a06032aebf7a43f5549af60a46820e18','admin','104.22.21.13',0,1797460083,1797460176),(6,1,'d84c611896589992d2c4551af9ef52da85cc4bdc100000d84c611896589992d2c4551af9ef52da85cc4bdc','admin','104.22.21.13',0,1797465682,1797472697),(7,1,'3e8e9325a387358242373a217d50e1a27ad15997999993e8e9325a387358242373a217d50e1a27ad15997','admin','104.22.21.13',0,1797481314,1797481666),(8,1,'ca98b6de522aec8d84c7064afd9d2f7c0f8e470199999ca98b6de522aec8d84c7064afd9d2f7c0f8e4701','admin','104.22.21.13',0,1797481868,1797502009),(9,1,'dc9585410a26b01a7a5fe84c3e03d4a693e25913100000dc9585410a26b01a7a5fe84c3e03d4a693e25913','admin','104.22.21.13',0,1797509267,1797527117),(10,1,'1256b677c4e3aa2793feca0b1e2a2f2e0878ca241000001256b677c4e3aa2793feca0b1e2a2f2e0878ca24','admin','172.71.151.64',0,1797515967,1797519543),(11,1,'8c24906076a84b1735c4eb6d85af63a6f5c3c31d999998c24906076a84b1735c4eb6d85af63a6f5c3c31d','admin','104.22.17.222',0,1797566830,1797573333),(12,1,'866798c11a20e7ff8d56e008e2f222d20b28e8d6100000866798c11a20e7ff8d56e008e2f222d20b28e8d6','admin','172.71.158.77',0,1797575516,1797584073),(13,1,'9c3be60eaf9fe0a8f125ade73228521cb137c605999999c3be60eaf9fe0a8f125ade73228521cb137c605','admin','172.71.151.63',0,1797591051,1797600774),(14,1,'f5b0113f7fd6f41868f0c96e81259aa83defdffe99999f5b0113f7fd6f41868f0c96e81259aa83defdffe','admin','172.71.154.205',0,1797592955,1797602856),(15,1,'5ddeaba322c95b8665285cf31a73e2697afdd4dc999995ddeaba322c95b8665285cf31a73e2697afdd4dc','admin','108.162.245.63',0,1797610493,1797614836),(16,1,'2bc9e2d78f13486ad3f38f7fed1ace8142cb1405999992bc9e2d78f13486ad3f38f7fed1ace8142cb1405','admin','104.22.21.13',0,1797629050,1797634013),(17,1,'7e04b1e5e70ad8e1cf45c9dfb7309c5547679d451000007e04b1e5e70ad8e1cf45c9dfb7309c5547679d45','admin','162.158.166.226',0,1797651400,1797653310),(18,1,'e2002f821a759a9b08f8662c8092d29ce0bd5460100000e2002f821a759a9b08f8662c8092d29ce0bd5460','admin','104.22.160.73',0,1797654319,1797664795),(19,1,'3c068be8b14b4a247cd83294afa1e4f1029ef0441000003c068be8b14b4a247cd83294afa1e4f1029ef044','admin','172.69.22.79',0,1797665263,1797666167),(20,1,'65d1a4fcea9c885c37075e4285b0816c138b083410000065d1a4fcea9c885c37075e4285b0816c138b0834','admin','172.69.22.78',0,1797666564,1797669482),(21,1,'6a4965dcd7eb1141c6dcb4d46cba0d62f6f25b76999996a4965dcd7eb1141c6dcb4d46cba0d62f6f25b76','admin','172.69.134.16',0,1797672487,1797673295),(22,1,'115d37642e98652a6bb8411964dbfaa0b3af1c64100000115d37642e98652a6bb8411964dbfaa0b3af1c64','admin','172.71.147.59',0,1797679203,1797681121),(23,2,'95475886191cc05dc96e2bffb091d3a6d821aa6c10000095475886191cc05dc96e2bffb091d3a6d821aa6c','admin','104.22.21.13',0,1797680180,1797680419),(24,1,'0f3b2613f0f7a5e73e4fba64bae232c154a8c7631000000f3b2613f0f7a5e73e4fba64bae232c154a8c763','admin','172.69.22.79',0,1797683164,1797699413),(25,2,'b7818def91496d5b1594b9860c1fde8532b1afcc100000b7818def91496d5b1594b9860c1fde8532b1afcc','admin','104.22.21.13',0,1797698714,1797698943),(26,1,'55acdea4735361c62f7b8d86d61c018fe68a75579999955acdea4735361c62f7b8d86d61c018fe68a7557','admin','104.22.21.13',0,1797701175,1797701187),(27,2,'f0990cd90f677d9c2e5dc0453c0e1907532ca9d399999f0990cd90f677d9c2e5dc0453c0e1907532ca9d3','admin','104.22.21.13',0,1797704640,1797704651);
/*!40000 ALTER TABLE `qf_access` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_admin`
--

DROP TABLE IF EXISTS `qf_admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_admin` (
  `admin_id` int NOT NULL AUTO_INCREMENT COMMENT 'UID',
  `admin_account` varchar(64) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '帐号',
  `admin_password` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '密码',
  `admin_salt` varchar(4) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '密码盐',
  `admin_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '用户昵称',
  `admin_idcard` varchar(18) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '身份证',
  `admin_truename` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '真实姓名',
  `admin_email` varchar(64) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '邮箱',
  `admin_money` decimal(9,2) NOT NULL DEFAULT '0.00' COMMENT '余额',
  `admin_group` int NOT NULL DEFAULT '0' COMMENT '用户组',
  `admin_ipreg` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '注册IP',
  `admin_status` int NOT NULL DEFAULT '0' COMMENT '1被禁用',
  `admin_createtime` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `admin_updatetime` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`admin_id`) USING BTREE,
  KEY `admin_group` (`admin_group`) USING BTREE,
  KEY `admin_name` (`admin_name`) USING BTREE,
  KEY `admin_password` (`admin_password`) USING BTREE,
  KEY `admin_account` (`admin_account`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_admin`
--

LOCK TABLES `qf_admin` WRITE;
/*!40000 ALTER TABLE `qf_admin` DISABLE KEYS */;
INSERT INTO `qf_admin` VALUES (1,'admin','9c04bae5933c326f96057bfb12d6a49508326001','cVVO','管理员','','','',0.00,1,'127.0.0.1',0,1797419800,1797701187),(2,'122523','4280e5fdf9ee8e336cbe6ff36b9b483ead67b3c5','ImEC','H','','','',0.00,1,'127.0.0.1',0,1797672539,1797704651);
/*!40000 ALTER TABLE `qf_admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_api_list`
--

DROP TABLE IF EXISTS `qf_api_list`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_api_list` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `name` varchar(100) NOT NULL COMMENT '线路名称',
  `type` varchar(20) NOT NULL DEFAULT 'api' COMMENT '接口类型：api（接口）、html（网页）、tg（TG频道）',
  `pantype` varchar(32) NOT NULL DEFAULT '0' COMMENT '网盘类型，多个用逗号分隔 0夸克2百度3UC4迅雷',
  `url` varchar(255) DEFAULT NULL COMMENT '请求地址或入口URL',
  `method` varchar(10) DEFAULT 'GET' COMMENT '请求方式：GET/POST，仅用于api/html类型',
  `fixed_params` text COMMENT '固定请求参数（JSON格式）',
  `headers` text COMMENT '请求头信息（JSON格式）',
  `field_map` text COMMENT '返回字段映射（JSON格式）',
  `count` int DEFAULT '0' COMMENT '最多取多少个资源',
  `html_item` varchar(255) DEFAULT NULL,
  `html_title` varchar(255) DEFAULT NULL,
  `html_url` varchar(255) DEFAULT NULL,
  `html_type` tinyint DEFAULT '0',
  `html_url2` varchar(255) DEFAULT NULL,
  `weight` int DEFAULT '0' COMMENT '权重，数值越大优先级越高',
  `status` tinyint(1) DEFAULT '1' COMMENT '是否启用：1启用，0禁用',
  `health_status` varchar(16) NOT NULL DEFAULT 'unknown' COMMENT '最近检测状态 unknown/healthy/error',
  `latency_ms` int NOT NULL DEFAULT '0' COMMENT '最近检测耗时(毫秒)',
  `checked_at` int NOT NULL DEFAULT '0' COMMENT '最近检测时间',
  `health_msg` varchar(255) NOT NULL DEFAULT '' COMMENT '最近检测结果说明',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=207 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='多线路接口配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_api_list`
--

LOCK TABLES `qf_api_list` WRITE;
/*!40000 ALTER TABLE `qf_api_list` DISABLE KEYS */;
INSERT INTO `qf_api_list` VALUES (1,'悠悠小站 API','api','0,2,3,4','https://uuxiao.cn/api/user/search','GET','{\"name\":\"{keyword}\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data\",\"fields\":{\"title\":\"name\",\"url\":\"url\"}}',10,NULL,NULL,NULL,0,NULL,3,0,'error',7211,1797509814,'未取到数据（7211 ms）',1797465848,1797683467),(2,'盘搜 API（夸克）','api','0,2,3,4','http://103.121.95.118:9090/api/search','GET','{\"kw\":\"{keyword}\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data.merged_by_type.quark\",\"fields\":{\"title\":\"note\",\"url\":\"url\",\"pwd\":\"password\",\"date\":\"datetime\"}}',20,NULL,NULL,NULL,0,NULL,9,0,'healthy',730,1797566886,'测试通过，取到 20 条（730 ms）',1797466442,1797683467),(3,'盘搜 API（百度）','api','0,2,3,4','http://103.121.95.118:9090/api/search','GET','{\"kw\":\"{keyword}\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data.merged_by_type.baidu\",\"fields\":{\"title\":\"note\",\"url\":\"url\",\"pwd\":\"password\",\"date\":\"datetime\"}}',20,NULL,NULL,NULL,0,NULL,8,0,'healthy',961,1797509795,'测试通过，取到 20 条（961 ms）',1797466442,1797683467),(4,'盘搜 API（UC）','api','0,2,3,4','http://103.121.95.118:9090/api/search','GET','{\"kw\":\"{keyword}\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data.merged_by_type.uc\",\"fields\":{\"title\":\"note\",\"url\":\"url\",\"pwd\":\"password\",\"date\":\"datetime\"}}',15,NULL,NULL,NULL,0,NULL,6,0,'healthy',992,1797509797,'测试通过，取到 15 条（992 ms）',1797466442,1797683467),(5,'盘搜 API（迅雷）','api','0,2,3,4','http://103.121.95.118:9090/api/search','GET','{\"kw\":\"{keyword}\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data.merged_by_type.xunlei\",\"fields\":{\"title\":\"note\",\"url\":\"url\",\"pwd\":\"password\",\"date\":\"datetime\"}}',15,NULL,NULL,NULL,0,NULL,7,0,'healthy',966,1797509796,'测试通过，取到 15 条（966 ms）',1797466442,1797683467),(6,'极客盘 API','api','0,2,3,4','https://b.funletu.com/search','POST','{\"keyword\":\"{keyword}\",\"categoryid\":0,\"filetypeid\":0,\"courseid\":1,\"page\":1,\"pageSize\":15,\"sortBy\":\"sort\",\"order\":\"desc\",\"offset\":0}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\",\"Content-Type\":\"application/json\"}','{\"list_path\":\"data.list\",\"fields\":{\"title\":\"title\",\"url\":\"url\"}}',10,NULL,NULL,NULL,0,NULL,2,0,'error',7335,1797509807,'未取到数据（7335 ms）',1797466442,1797683467),(7,'PTGer资源 API','api','0,2,3,4','https://files.ptger.cn/api/files/vagueQuery','GET','{\"name\":\"{keyword}\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data\",\"fields\":{\"title\":\"source.name\",\"url\":\"source.url\"}}',10,NULL,NULL,NULL,0,NULL,5,0,'error',5654,1797509820,'未取到数据（5654 ms）',1797466442,1797683467),(8,'翼彩短剧 API','api','0,2,3,4','https://ai-img.ycubbs.cn/api/duanju/search','GET','{\"name\":\"{keyword}\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data\",\"fields\":{\"title\":\"name\",\"url\":\"url\"}}',10,NULL,NULL,NULL,0,NULL,1,0,'error',7783,1797509828,'未取到数据（7783 ms）',1797466442,1797683467),(9,'KuoApp短剧 API','api','0,2,3,4','https://kuoapp.com/duanju/api.php','GET','{\"param\":\"1\",\"name\":\"{keyword}\",\"page\":\"1\"}','{\"User-Agent\":\"Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36\"}','{\"list_path\":\"data\",\"fields\":{\"title\":\"name\",\"url\":\"url\"}}',10,NULL,NULL,NULL,0,NULL,1000010,1,'healthy',2433,1797509800,'测试通过，取到 2 条（2433 ms）',1797466442,1797683467),(13,'TG·热门短剧影视综艺动态漫小说网盘免费分享','tg','0,2,3,4','aiduanju666','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,62,1,'healthy',2756,1797691851,'测试通过（仙逆）取到 2 条（2756 ms）',1797470309,1797680418),(14,'TG·阿里、夸克、百度网盘4K影视资源','tg','0,2,3,4','Aliyun_4K_Movies','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,69,1,'healthy',1284,1797691824,'测试通过（仙逆）取到 10 条（1284 ms）',1797470309,1797680418),(15,'TG·网盘(高品质)影视','tg','0,2,3,4','alyp_17362','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,77,1,'healthy',1341,1797691800,'测试通过（仙逆）取到 10 条（1341 ms）',1797470309,1797680418),(16,'TG·百草网盘资源','tg','0,2,3,4','baicaoZY','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000117,1,'healthy',1420,1797691643,'测试通过（仙逆）取到 10 条（1420 ms）',1797470309,1797680418),(17,'TG·百度网盘资源频道','tg','0,2,3,4','Baidu_netdisk','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000108,1,'healthy',1228,1797691675,'测试通过（仙逆）取到 10 条（1228 ms）',1797470309,1797680418),(18,'TG·电影网盘分享频道','tg','0,2,3,4','bdbdndn11','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,60,1,'healthy',2350,1797691858,'测试通过（仙逆）取到 8 条（2350 ms）',1797470309,1797680418),(19,'TG·百度网盘综合频道','tg','0,2,3,4','bdwpzhpd','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,83,1,'healthy',8991,1797691784,'测试通过（仙逆）取到 10 条（8991 ms）',1797470309,1797680418),(20,'TG·书之领域图书馆','tg','0,2,3,4','BooksRealm','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,34,1,'nodata',2153,1797692059,'这 3 个关键词都没结果，但线路本身可访问（2153 ms）',1797470309,1797680418),(21,'TG·Shares_115_Channel','tg','0,2,3,4','Channel_Shares_115','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,24,1,'nodata',3547,1797692141,'这 3 个关键词都没结果，但线路本身可访问（3547 ms）',1797470309,1797680419),(22,'TG·磁力电影分享','tg','0,2,3,4','cilidianying','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,41,1,'nodata',2141,1797692010,'这 3 个关键词都没结果，但线路本身可访问（2141 ms）',1797470309,1797680418),(23,'TG·无损音乐分享频道','tg','0,2,3,4','D_wusun','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,61,1,'healthy',1397,1797691855,'测试通过（庆余年）取到 1 条（1397 ms）',1797470309,1797680418),(24,'TG·4K影视屋(分屋）-蓝光无损电影','tg','0,2,3,4','dianying4k','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,94,1,'healthy',1088,1797691745,'测试通过（仙逆）取到 1 条（1088 ms）',1797470309,1797680418),(25,'TG·影视资源发布频道(百度)','tg','0,2,3,4','djya5','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,92,1,'healthy',739,1797691750,'测试通过（仙逆）取到 2 条（739 ms）',1797470309,1797680418),(26,'TG·豆儿盘','tg','0,2,3,4','douerpan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000120,1,'healthy',813,1797691635,'测试通过（仙逆）取到 1 条（813 ms）',1797470309,1797680418),(27,'TG·电子书|阅读|学习|课程','tg','0,2,3,4','dzsgx','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000105,1,'healthy',1375,1797691683,'测试通过（庆余年）取到 1 条（1375 ms）',1797470309,1797680418),(28,'TG·动漫/动画资源频道','tg','0,2,3,4','fcij5','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,93,1,'healthy',760,1797691748,'测试通过（仙逆）取到 3 条（760 ms）',1797470309,1797680418),(29,'TG·Fang的资源分享群','tg','0,2,3,4','FLMdongtianfudi','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,96,1,'healthy',3236,1797691737,'测试通过（仙逆）取到 1 条（3236 ms）',1797470309,1797680418),(30,'TG·剧迷115影视完结频道','tg','0,2,3,4','gimy100','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,31,1,'nodata',2137,1797692083,'这 3 个关键词都没结果，但线路本身可访问（2137 ms）',1797470309,1797680418),(31,'TG·夸克网盘资源库🅥','tg','0,2,3,4','gokuapan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000112,1,'healthy',1421,1797691661,'测试通过（仙逆）取到 5 条（1421 ms）',1797470309,1797680418),(32,'TG·网盘资源分享频道🅥','tg','0,2,3,4','gotopan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000107,1,'healthy',1416,1797691677,'测试通过（仙逆）取到 5 条（1416 ms）',1797470309,1797680418),(33,'TG·光鸭云盘资源频道','tg','0,2,3,4','guangyapan_episode','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,56,1,'nodata',5097,1797691890,'这 3 个关键词都没结果，但线路本身可访问（5097 ms）',1797470309,1797680418),(34,'TG·光鸭云盘资源频道','tg','0,2,3,4','guangyapindao','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,27,1,'nodata',2245,1797692112,'这 3 个关键词都没结果，但线路本身可访问（2245 ms）',1797470309,1797680418),(35,'TG·光鸭网盘Gyy 完结频道','tg','0,2,3,4','guangyaya2026','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,25,1,'nodata',4776,1797692131,'这 3 个关键词都没结果，但线路本身可访问（4776 ms）',1797470309,1797680419),(36,'TG·国漫 | 网盘频道（4K）','tg','0,2,3,4','guoman4K','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,73,1,'healthy',1174,1797691812,'测试通过（仙逆）取到 10 条（1174 ms）',1797470309,1797680418),(37,'TG·影视热门更新','tg','0,2,3,4','hdhhd21','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000110,1,'healthy',1191,1797691667,'测试通过（仙逆）取到 1 条（1191 ms）',1797470309,1797680418),(38,'TG·云盘分享站TG频道','tg','0,2,3,4','iby668','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000113,1,'healthy',2780,1797691658,'测试通过（庆余年）取到 4 条（2780 ms）',1797470309,1797680418),(39,'TG·京东资源分享群','tg','0,2,3,4','jdbigdiscount','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,37,1,'nodata',2786,1797692038,'这 3 个关键词都没结果，但线路本身可访问（2786 ms）',1797470309,1797680418),(40,'TG·短剧网盘分享','tg','0,2,3,4','jdjdn1111','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,18,1,'healthy',2207,1797692200,'测试通过（庆余年）取到 7 条（2207 ms）',1797470309,1797680419),(41,'TG·电影资源频道(4K、REMUXE/原盘)','tg','0,2,3,4','jnjy_5','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,98,1,'healthy',710,1797691729,'测试通过（仙逆）取到 1 条（710 ms）',1797470309,1797680418),(42,'TG·电视剧资源频道','tg','0,2,3,4','jpnd5','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,40,1,'nodata',2010,1797692016,'这 3 个关键词都没结果，但线路本身可访问（2010 ms）',1797470309,1797680418),(43,'TG·精选网盘资源','tg','0,2,3,4','jxwpzy','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,97,1,'healthy',677,1797691731,'测试通过（仙逆）取到 1 条（677 ms）',1797470309,1797680418),(44,'TG·精准猫咪网盘资源','tg','0,2,3,4','jzmm_123pan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,68,1,'healthy',1102,1797691826,'测试通过（仙逆）取到 10 条（1102 ms）',1797470309,1797680418),(45,'TG·电子书资源分享 📚','tg','0,2,3,4','KaiPanshare','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,46,1,'healthy',1443,1797691971,'测试通过（庆余年）取到 3 条（1443 ms）',1797470309,1797680418),(46,'TG·热门短剧每日更新夸克网盘百度网盘资源分享','tg','0,2,3,4','kduanju','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,21,1,'nodata',5461,1797692179,'这 3 个关键词都没结果，但线路本身可访问（5461 ms）',1797470309,1797680419),(47,'TG·夸克网盘资源俱乐部','tg','0,2,3,4','kkdj001','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,64,1,'healthy',2279,1797691841,'测试通过（仙逆）取到 3 条（2279 ms）',1797470309,1797680418),(48,'TG·夸克网盘动漫资源','tg','0,2,3,4','kuakedongman','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,89,1,'healthy',2154,1797691759,'测试通过（仙逆）取到 6 条（2154 ms）',1797470309,1797680418),(49,'TG·酷鱼 4K云盘影视｜夸克 UC 百度','tg','0,2,3,4','kuyupan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,76,1,'healthy',1185,1797691804,'测试通过（仙逆）取到 10 条（1185 ms）',1797470309,1797680418),(50,'TG·LEO网盘搜集','tg','0,2,3,4','leoziyuan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000106,1,'healthy',1277,1797691679,'测试通过（仙逆）取到 10 条（1277 ms）',1797470309,1797680418),(51,'TG·115网盘资源分享频道','tg','0,2,3,4','Lsp115','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,16,1,'nodata',3164,1797692220,'这 3 个关键词都没结果，但线路本身可访问（3164 ms）',1797470309,1797680419),(52,'TG·影视资源发布频道(夸克)','tg','0,2,3,4','mqte5','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,86,1,'healthy',750,1797691767,'测试通过（仙逆）取到 2 条（750 ms）',1797470309,1797680418),(53,'TG·海外影视资源频道(夸克、阿里、百度)','tg','0,2,3,4','Netdisk_Movies','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,91,1,'healthy',816,1797691752,'测试通过（仙逆）取到 2 条（816 ms）',1797470309,1797680418),(54,'TG·影视分享频道','tg','0,2,3,4','newproductsourcing','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,36,1,'nodata',2488,1797692045,'这 3 个关键词都没结果，但线路本身可访问（2488 ms）',1797470309,1797680418),(55,'TG·盘酱酱Club✨','tg','0,2,3,4','PanjClub','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,84,1,'healthy',1454,1797691773,'测试通过（仙逆）取到 10 条（1454 ms）',1797470309,1797680418),(56,'TG·盘子-夸克百度光鸭云盘资源发布','tg','0,2,3,4','Panzi88com','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000111,1,'healthy',1312,1797691664,'测试通过（仙逆）取到 10 条（1312 ms）',1797470309,1797680418),(57,'TG·盘链资源频道','tg','0,2,3,4','peccxinpd','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000116,1,'healthy',1183,1797691646,'测试通过（仙逆）取到 9 条（1183 ms）',1797470309,1797680418),(58,'TG·片荒急救站-115/阿里/百度/夸克/光鸭云盘 影视网盘分享','tg','0,2,3,4','phzvip','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,90,1,'healthy',1239,1797691755,'测试通过（仙逆）取到 1 条（1239 ms）',1797470309,1797680418),(59,'TG·PikPak磁链资源分享','tg','0,2,3,4','PikPak_Share_Channel','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,43,1,'nodata',2401,1797691995,'这 3 个关键词都没结果，但线路本身可访问（2401 ms）',1797470309,1797680418),(60,'TG·迅雷网盘资源分享','tg','0,2,3,4','pxyunpanxunlei','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000102,1,'nodata',4264,1797691702,'这 3 个关键词都没结果，但线路本身可访问（4264 ms）',1797470309,1797680418),(61,'TG·阿里云盘吧','tg','0,2,3,4','Q66Share','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000104,1,'healthy',2386,1797691688,'测试通过（庆余年）取到 10 条（2386 ms）',1797470309,1797680418),(62,'TG·QQ资源岛-破解软件分享','tg','0,2,3,4','QQZYDAPP','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,44,1,'nodata',2046,1797691986,'这 3 个关键词都没结果，但线路本身可访问（2046 ms）',1797470309,1797680418),(63,'TG·夸克云盘影视资源频道','tg','0,2,3,4','Quark_Movies','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,74,1,'healthy',1101,1797691809,'测试通过（仙逆）取到 10 条（1101 ms）',1797470309,1797680418),(64,'TG·热门夸克资源','tg','0,2,3,4','quark_res','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000103,1,'healthy',2194,1797691693,'测试通过（疾风劲草）取到 1 条（2194 ms）',1797470309,1797680418),(65,'TG·夸克网盘资源收藏夹','tg','0,2,3,4','QuarkFree','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,63,1,'healthy',4434,1797691847,'测试通过（仙逆）取到 1 条（4434 ms）',1797470309,1797680418),(66,'TG·115影视资源分享频道','tg','0,2,3,4','QukanMovie','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,14,1,'nodata',3647,1797692238,'这 3 个关键词都没结果，但线路本身可访问（3647 ms）',1797470309,1797680419),(67,'TG·热播综合网盘资源','tg','0,2,3,4','rbzhwpzy','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,82,1,'healthy',1330,1797691787,'测试通过（仙逆）取到 10 条（1330 ms）',1797470309,1797680418),(68,'TG·光鸭云盘影视热更频道','tg','0,2,3,4','regengguangya','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,13,1,'nodata',3369,1797692248,'这 3 个关键词都没结果，但线路本身可访问（3369 ms）',1797470309,1797680419),(69,'TG·安卓软件游戏破解资源分享','tg','0,2,3,4','rjyxfx','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,85,1,'healthy',1196,1797691770,'测试通过（仙逆）取到 1 条（1196 ms）',1797470309,1797680418),(70,'TG·影视动漫分享|SeedHub|夸克|网盘|🧲','tg','0,2,3,4','seedhub_pro','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,70,1,'healthy',2303,1797691821,'测试通过（仙逆）取到 3 条（2303 ms）',1797470309,1797680418),(71,'TG·阿里云盘发布频道','tg','0,2,3,4','shareAliyun','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,11,1,'nodata',3042,1797692269,'这 3 个关键词都没结果，但线路本身可访问（3042 ms）',1797470309,1797680419),(72,'TG·网盘高分影视|资源分享','tg','0,2,3,4','SharePanFilms','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,35,1,'nodata',2002,1797692052,'这 3 个关键词都没结果，但线路本身可访问（2002 ms）',1797470309,1797680418),(73,'TG·搜短剧|热门短剧|抖音短剧|唯库影视','tg','0,2,3,4','soduanju','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,12,1,'nodata',3776,1797692259,'这 3 个关键词都没结果，但线路本身可访问（3776 ms）',1797470309,1797680419),(74,'TG·电影资源分享频道','tg','0,2,3,4','solidsexydoll','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,10,1,'nodata',2170,1797692276,'这 3 个关键词都没结果，但线路本身可访问（2170 ms）',1797470309,1797680419),(75,'TG·🌈破解软件分享✨','tg','0,2,3,4','syrjfx_sl','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,9,1,'healthy',2509,1797692282,'测试通过（庆余年）取到 1 条（2509 ms）',1797470309,1797680419),(76,'TG·我的资源频道','tg','0,2,3,4','taoxgzy','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,81,1,'healthy',1125,1797691790,'测试通过（仙逆）取到 10 条（1125 ms）',1797470309,1797680418),(77,'TG·热门影视、综艺网盘资源频道','tg','0,2,3,4','TG654TG','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,79,1,'healthy',1387,1797691795,'测试通过（仙逆）取到 3 条（1387 ms）',1797470309,1797680418),(78,'TG·梦鱼网盘资源','tg','0,2,3,4','tgbokee','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,58,1,'healthy',2033,1797691867,'测试通过（仙逆）取到 10 条（2033 ms）',1797470309,1797680418),(79,'TG·资源宇宙7','tg','0,2,3,4','tgsearchers7','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,67,1,'healthy',1352,1797691830,'测试通过（仙逆）取到 10 条（1352 ms）',1797470309,1797680418),(80,'TG·天翼云盘资源频道','tg','0,2,3,4','tyypzhpd','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,23,1,'nodata',4975,1797692160,'这 3 个关键词都没结果，但线路本身可访问（4975 ms）',1797470309,1797680419),(81,'TG·夸克百度UC迅雷网盘资源分享','tg','0,2,3,4','ucquark','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,71,1,'healthy',1268,1797691817,'测试通过（仙逆）取到 10 条（1268 ms）',1797470309,1797680418),(82,'TG·UC网盘资源分享','tg','0,2,3,4','ucshare','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,29,1,'healthy',3517,1797692097,'测试通过（疾风劲草）取到 9 条（3517 ms）',1797470309,1797680418),(83,'TG·懒狗集中营-115/阿里/百度/迅雷/夸克 影视分享','tg','0,2,3,4','vip115hot','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,87,1,'healthy',980,1797691765,'测试通过（仙逆）取到 6 条（980 ms）',1797470309,1797680418),(84,'TG·观影视界[GyWEB]','tg','0,2,3,4','WFYSFX03','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,75,1,'healthy',1166,1797691806,'测试通过（仙逆）取到 9 条（1166 ms）',1797470309,1797680418),(85,'TG·123网盘','tg','0,2,3,4','wp123zy','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,80,1,'healthy',1376,1797691792,'测试通过（仙逆）取到 7 条（1376 ms）',1797470309,1797680418),(86,'TG·网盘吧@夸克百度迅雷光鸭网盘资源','tg','0,2,3,4','wpan8','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000119,1,'healthy',1129,1797691637,'测试通过（仙逆）取到 10 条（1129 ms）',1797470309,1797680418),(87,'TG·夸克百度迅雷UC综合网盘频道','tg','0,2,3,4','WPpindao','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,17,1,'nodata',3653,1797692209,'这 3 个关键词都没结果，但线路本身可访问（3653 ms）',1797470309,1797680419),(88,'TG·考公考研自习室','tg','0,2,3,4','wpzyk','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,38,1,'nodata',3066,1797692031,'这 3 个关键词都没结果，但线路本身可访问（3066 ms）',1797470309,1797680418),(89,'TG·短剧更新频道|擦边短剧|热播短剧夸克百度网盘免费分享','tg','0,2,3,4','xiangnikanj','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,72,1,'healthy',1375,1797691815,'测试通过（仙逆）取到 1 条（1375 ms）',1797470309,1797680418),(90,'TG·短剧更新频道|擦边短剧|热播短剧夸克百度网盘免费分享','tg','0,2,3,4','xiangnikanj3075','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,33,1,'nodata',4133,1797692068,'这 3 个关键词都没结果，但线路本身可访问（4133 ms）',1797470309,1797680418),(91,'TG·肯德基の4K影视综合电影云盘站','tg','0,2,3,4','XiangxiuNBB','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,78,1,'healthy',1142,1797691797,'测试通过（仙逆）取到 10 条（1142 ms）',1797470309,1797680418),(92,'TG·小七分享社-破解软件VPN','tg','0,2,3,4','XQFXS','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,30,1,'nodata',3283,1797692091,'这 3 个关键词都没结果，但线路本身可访问（3283 ms）',1797470309,1797680418),(93,'TG·学习资料百宝库','tg','0,2,3,4','xuexiziliaobaibaoku','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000121,1,'healthy',763,1797691633,'测试通过（仙逆）取到 3 条（763 ms）',1797470309,1797680418),(94,'TG·短剧|动漫|影视|迅雷云盘|光鸭云盘资源','tg','0,2,3,4','xunleip','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,99,1,'healthy',674,1797691728,'测试通过（仙逆）取到 1 条（674 ms）',1797470309,1797680418),(95,'TG·迅雷网盘资源频道','tg','0,2,3,4','XunLeiPinDao','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,88,1,'healthy',1212,1797691763,'测试通过（仙逆）取到 8 条（1212 ms）',1797470309,1797680418),(96,'TG·123云盘资源频道','tg','0,2,3,4','xx123pan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,15,1,'nodata',3281,1797692230,'这 3 个关键词都没结果，但线路本身可访问（3281 ms）',1797470309,1797680419),(97,'TG·学习资料分享','tg','0,2,3,4','xxziliao','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,57,1,'nodata',2138,1797691877,'这 3 个关键词都没结果，但线路本身可访问（2138 ms）',1797470309,1797680418),(98,'TG·学习资料指南','tg','0,2,3,4','xxzlzn','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,54,1,'nodata',1976,1797691904,'这 3 个关键词都没结果，但线路本身可访问（1976 ms）',1797470309,1797680418),(99,'TG·爷青回动画分享频道','tg','0,2,3,4','yeqingjie_GJG666','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,95,1,'healthy',2746,1797691741,'测试通过（仙逆）取到 1 条（2746 ms）',1797470309,1797680418),(100,'TG·夸克-百度-网盘收藏资源-游戏-影视-教材-学习资料-成人学习资料','tg','0,2,3,4','youxigs','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000115,1,'healthy',1153,1797691648,'测试通过（仙逆）取到 10 条（1153 ms）',1797470309,1797680418),(101,'TG·YOYO资源|夸克|UC|短剧|影视','tg','0,2,3,4','yoyokuakeduanju','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,59,1,'healthy',2572,1797691863,'测试通过（仙逆）取到 1 条（2572 ms）',1797470309,1797680418),(102,'TG·网盘资源收藏(123云盘)','tg','0,2,3,4','yp123pan','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,19,1,'nodata',2636,1797692196,'这 3 个关键词都没结果，但线路本身可访问（2636 ms）',1797470309,1797680419),(103,'TG·网盘资源收藏(移动云盘)','tg','0,2,3,4','yunpan139','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,20,1,'nodata',3620,1797692188,'这 3 个关键词都没结果，但线路本身可访问（3620 ms）',1797470309,1797680419),(104,'TG·鹏星の4K影视综合电影云盘站','tg','0,2,3,4','yunpanNB','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000124,1,'healthy',821,1797691620,'测试通过（仙逆）取到 1 条（821 ms）',1797470309,1797680418),(105,'TG·夸克网盘资源分享','tg','0,2,3,4','yunpanquark','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000123,1,'healthy',753,1797691629,'测试通过（仙逆）取到 1 条（753 ms）',1797470309,1797680418),(106,'TG·网盘资源收藏(UC网盘)','tg','0,2,3,4','yunpanuc','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000114,1,'healthy',1452,1797691650,'测试通过（仙逆）取到 10 条（1452 ms）',1797470309,1797680418),(107,'TG·云盘影库|4K影视网盘资源','tg','0,2,3,4','yunpanx','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000109,1,'healthy',1557,1797691671,'测试通过（仙逆）取到 4 条（1557 ms）',1797470309,1797680418),(108,'TG·网盘资源收藏(迅雷云盘)','tg','0,2,3,4','yunpanxunlei','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000118,1,'healthy',1263,1797691639,'测试通过（仙逆）取到 10 条（1263 ms）',1797470309,1797680418),(109,'TG·影音基地','tg','0,2,3,4','yy80986098','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,65,1,'healthy',2959,1797691838,'测试通过（仙逆）取到 10 条（2959 ms）',1797470309,1797680418),(110,'TG·网盘资源合集频道','tg','0,2,3,4','yydf_hzl','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,66,1,'healthy',1366,1797691833,'测试通过（仙逆）取到 10 条（1366 ms）',1797470309,1797680418),(111,'TG·短剧夸克网盘资源分享交流','tg','0,2,3,4','zdqxm','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,1000122,1,'healthy',762,1797691631,'测试通过（仙逆）取到 2 条（762 ms）',1797470309,1797680418),(112,'TG·VIP资源共享','tg','0,2,3,4','zh_vip','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,39,1,'nodata',2110,1797692024,'这 3 个关键词都没结果，但线路本身可访问（2110 ms）',1797470309,1797680418),(113,'TG·资源发布','tg','0,2,3,4','zyfb123','GET',NULL,NULL,NULL,10,NULL,NULL,NULL,0,NULL,22,1,'nodata',4251,1797692168,'这 3 个关键词都没结果，但线路本身可访问（4251 ms）',1797470309,1797680419),(118,'1','api','0,2,3,4','http://api.leapteam.cn/api/netdis.php','GET','{\n    \"search\": \"{keyword}\"\n}',NULL,'{\n    \"list_path\": \"数组字段\",\n    \"fields\": {\n        \"title\": \"资源名称\",\n        \"url\": \"资源地址\"\n    }\n}',5,NULL,NULL,NULL,0,NULL,4,0,'error',5918,1797568681,'未取到数据（5918 ms）',1797568670,1797683467),(119,'tianyifc','tg','0,2,3,4','tianyifc','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,49,1,'nodata',2031,1797691944,'这 3 个关键词都没结果，但线路本身可访问（2031 ms）',1797614635,1797680418),(120,'mcph02','tg','0,2,3,4','mcph02','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,48,1,'nodata',2745,1797691957,'这 3 个关键词都没结果，但线路本身可访问（2745 ms）',1797614635,1797680418),(121,'mcph03','tg','0,2,3,4','mcph03','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,26,1,'nodata',2133,1797692119,'这 3 个关键词都没结果，但线路本身可访问（2133 ms）',1797614635,1797680419),(122,'ucwpzy','tg','0,2,3,4','ucwpzy','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,50,1,'nodata',1981,1797691937,'这 3 个关键词都没结果，但线路本身可访问（1981 ms）',1797614635,1797680418),(123,'yingshifenxiang123','tg','0,2,3,4','yingshifenxiang123','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,52,1,'nodata',3397,1797691919,'这 3 个关键词都没结果，但线路本身可访问（3397 ms）',1797614635,1797680418),(124,'yunpan189','tg','0,2,3,4','yunpan189','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,47,1,'nodata',2096,1797691967,'这 3 个关键词都没结果，但线路本身可访问（2096 ms）',1797614635,1797680418),(125,'movielover8888_film3','tg','0,2,3,4','movielover8888_film3','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,5,1,'nodata',3538,1797692322,'这 3 个关键词都没结果，但线路本身可访问（3538 ms）',1797614635,1797680419),(126,'cbduanju','tg','0,2,3,4','cbduanju','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,42,1,'nodata',2060,1797692002,'这 3 个关键词都没结果，但线路本身可访问（2060 ms）',1797614635,1797680418),(127,'ciliziyuanku','tg','0,2,3,4','ciliziyuanku','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,53,1,'nodata',2129,1797691911,'这 3 个关键词都没结果，但线路本身可访问（2129 ms）',1797614635,1797680418),(128,'regeng115','tg','0,2,3,4','regeng115','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,8,1,'nodata',1960,1797692293,'这 3 个关键词都没结果，但线路本身可访问（1960 ms）',1797614635,1797680419),(129,'regeng123','tg','0,2,3,4','regeng123','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,45,1,'nodata',2028,1797691978,'这 3 个关键词都没结果，但线路本身可访问（2028 ms）',1797614635,1797680418),(130,'pan_guangya','tg','0,2,3,4','pan_guangya','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,28,1,'nodata',2730,1797692106,'这 3 个关键词都没结果，但线路本身可访问（2730 ms）',1797614635,1797680418),(131,'guangya_hdhive','tg','0,2,3,4','guangya_hdhive','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,6,1,'nodata',4869,1797692310,'这 3 个关键词都没结果，但线路本身可访问（4869 ms）',1797614635,1797680419),(132,'domgmingapk','tg','0,2,3,4','domgmingapk','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,3,1,'error',2154,1797692341,'多关键词均失败：仙逆=error，庆余年=error，疾风劲草=error（2154 ms）',1797614635,1797680419),(133,'gimy115iso','tg','0,2,3,4','gimy115iso','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,4,1,'nodata',3457,1797692330,'这 3 个关键词都没结果，但线路本身可访问（3457 ms）',1797614635,1797680419),(134,'xvth5','tg','0,2,3,4','xvth5','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,7,1,'nodata',2680,1797692302,'这 3 个关键词都没结果，但线路本身可访问（2680 ms）',1797614635,1797680419),(135,'zhoulanziyuan','tg','0,2,3,4','zhoulanziyuan','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,32,1,'nodata',1970,1797692076,'这 3 个关键词都没结果，但线路本身可访问（1970 ms）',1797614635,1797680418),(136,'ruanjianfenxiang77','tg','0,2,3,4','ruanjianfenxiang77','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,2,1,'error',2137,1797692354,'多关键词均失败：仙逆=error，庆余年=error，疾风劲草=error（2137 ms）',1797614635,1797680419),(137,'a123fxme','tg','0,2,3,4','a123fxme','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,55,1,'nodata',1994,1797691897,'这 3 个关键词都没结果，但线路本身可访问（1994 ms）',1797614635,1797680418),(138,'gdsharing','tg','0,2,3,4','gdsharing','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,1,1,'error',3307,1797692364,'多关键词均失败：仙逆=error，庆余年=error，疾风劲草=error（3307 ms）',1797614635,1797680419),(139,'baidyunpan','tg','0,2,3,4','baidyunpan','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,1000101,1,'nodata',4120,1797691710,'这 3 个关键词都没结果，但线路本身可访问（4120 ms）',1797614635,1797680418),(140,'yunpans','tg','0,2,3,4','yunpans','GET',NULL,NULL,NULL,5,NULL,NULL,NULL,0,NULL,51,1,'nodata',2041,1797691927,'这 3 个关键词都没结果，但线路本身可访问（2041 ms）',1797614635,1797680418),(171,'aipan','tg','0,2,3,4','aipan','GET','{\n    \"search\": \"{keyword}\"\n}',NULL,'{\n    \"list_path\": \"数组字段\",\n    \"fields\": {\n        \"title\": \"资源名称\",\n        \"url\": \"资源地址\"\n    }\n}',5,NULL,NULL,NULL,0,NULL,1000100,1,'error',3251,1797691726,'多关键词均失败：仙逆=error，庆余年=error，疾风劲草=error（3251 ms）',1797657456,1797680418),(172,'插件 · 爱盼','ps','0,2,3,4','aipan','GET','','','',8,'','','',0,'',31,1,'healthy',2074,1797672900,'测试通过（仙逆）取到 2 条（2074 ms）',1797667669,1797672749),(173,'插件 · 多多影视','ps','0,2,3,4','duoduo','GET','','','',8,'','','',0,'',27,0,'error',2950,1797672910,'多关键词均失败：仙逆=error，庆余年=error，疾风劲草=error（2950 ms）',1797667669,1797672749),(175,'homiol','ps','0,2,3,4','hdmoli','GET','{\n    \"search\": \"{keyword}\"\n}',NULL,'{\n    \"list_path\": \"数组字段\",\n    \"fields\": {\n        \"title\": \"资源名称\",\n        \"url\": \"资源地址\"\n    }\n}',5,NULL,NULL,NULL,0,NULL,28,1,'nodata',264,1797686741,'这 3 个关键词都没结果，但线路本身可访问（264 ms）',1797667862,1797672749),(176,'插件 · PanSou 接口','ps','0,2,3,4','pansou','GET','','','',8,'','','',0,'',26,0,'error',27,1797672911,'多关键词均失败：仙逆=error，庆余年=error，疾风劲草=error（27 ms）',1797669060,1797672749),(177,'插件 · Jutoushe','ps','0,2,3,4','jutoushe','GET','','','',8,'','','',0,'',25,0,'error',31241,1797672967,'多关键词均失败：仙逆=error，庆余年=error，疾风劲草=error（31241 ms）',1797669060,1797672749),(178,'插件 · Labi','ps','0,2,3,4','labi','GET','','','',8,'','','',0,'',24,0,'unknown',0,0,'',1797669060,1797672749),(179,'插件 · LIBVIO','ps','0,2,3,4','libvio','GET','','','',8,'','','',0,'',23,0,'unknown',0,0,'',1797669060,1797672749),(180,'插件 · Susu','ps','0,2,3,4','susu','GET','','','',8,'','','',0,'',22,0,'unknown',0,0,'',1797669060,1797672749),(181,'插件 · Wanou','ps','0,2,3,4','wanou','GET','','','',8,'','','',0,'',29,0,'nodata',185,1797672903,'这 3 个关键词都没结果，但线路本身可访问（185 ms）',1797669060,1797672749),(182,'插件 · Zhizhen','ps','0,2,3,4','zhizhen','GET','','','',8,'','','',0,'',21,0,'error',0,0,'插件未实现（仅登记，搜索时跳过）',1797669060,1797672749),(183,'插件 · Cilixiong','ps','0,2,3,4','clxiong','GET','','','',8,'','','',0,'',20,0,'unknown',0,0,'',1797669060,1797672749),(184,'插件 · Duanjugou','ps','0,2,3,4','djgou','GET','','','',8,'','','',0,'',19,0,'unknown',0,0,'',1797669060,1797672749),(185,'插件 · Huban','ps','0,2,3,4','huban','GET','','','',8,'','','',0,'',18,0,'unknown',0,0,'',1797669060,1797672749),(186,'插件 · Muou','ps','0,2,3,4','muou','GET','','','',8,'','','',0,'',17,0,'unknown',0,0,'',1797669060,1797672749),(187,'插件 · Nsgame','ps','0,2,3,4','nsgame','GET','','','',8,'','','',0,'',16,0,'unknown',0,0,'',1797669060,1797672749),(188,'插件 · Ouge','ps','0,2,3,4','ouge','GET','','','',8,'','','',0,'',15,0,'unknown',0,0,'',1797669060,1797672749),(189,'插件 · Shandian','ps','0,2,3,4','shandian','GET','','','',8,'','','',0,'',14,0,'unknown',0,0,'',1797669060,1797672749),(190,'插件 · Yunsou','ps','0,2,3,4','yunsou','GET','','','',8,'','','',0,'',13,0,'unknown',0,0,'',1797669060,1797672749),(191,'插件 · Cldi','ps','0,2,3,4','cldi','GET','','','',8,'','','',0,'',12,0,'unknown',0,0,'',1797669060,1797672749),(192,'插件 · 磁力猫','ps','0,2,3,4','clmao','GET','','','',8,'','','',0,'',11,1,'healthy',2076,1797686744,'测试通过（仙逆）取到 8 条（2076 ms）',1797669060,1797672754),(193,'插件 · Cyg','ps','0,2,3,4','cyg','GET','','','',8,'','','',0,'',10,0,'unknown',0,0,'',1797669060,1797672749),(194,'插件 · Gying','ps','0,2,3,4','gying','GET','','','',8,'','','',0,'',9,0,'error',0,0,'插件未实现（仅登记，搜索时跳过）',1797669060,1797672749),(195,'插件 · 混合盘','ps','0,2,3,4','hunhepan','GET','','','',8,'','','',0,'',8,0,'unknown',0,0,'',1797669060,1797672749),(196,'插件 · Nyaa(磁力)','ps','0,2,3,4','nyaa','GET','','','',8,'','','',0,'',7,1,'healthy',718,1797686744,'测试通过（仙逆）取到 8 条（718 ms）',1797669060,1797672761),(197,'插件 · PanSearch','ps','0,2,3,4','pansearch','GET','','','',8,'','','',0,'',6,0,'unknown',0,0,'',1797669060,1797672749),(198,'插件 · ThePirateBay','ps','0,2,3,4','thepiratebay','GET','','','',8,'','','',0,'',5,1,'healthy',69,1797686745,'测试通过（仙逆）取到 8 条（69 ms）',1797669060,1797672776),(199,'插件 · 6v电影','ps','0,2,3,4','xb6v','GET','','','',8,'','','',0,'',4,0,'unknown',0,0,'',1797669060,1797672749),(200,'插件 · Xdpan','ps','0,2,3,4','xdpan','GET','','','',8,'','','',0,'',3,0,'unknown',0,0,'',1797669060,1797672749),(201,'插件 · 校长影视','ps','0,2,3,4','xiaozhang','GET','','','',8,'','','',0,'',2,0,'error',0,0,'插件未实现（仅登记，搜索时跳过）',1797669060,1797672749),(202,'插件 · U3C3','ps','0,2,3,4','u3c3','GET','','','',8,'','','',0,'',1,0,'unknown',0,0,'',1797669060,1797672749),(206,'xiaoxiong','ps','0,2,3,4','doc|mirror:m2612190c299f4b','GET','{\n    \"search\": \"{keyword}\"\n}',NULL,'{\n    \"list_path\": \"数组字段\",\n    \"fields\": {\n        \"title\": \"资源名称\",\n        \"url\": \"资源地址\"\n    }\n}',5,NULL,NULL,NULL,0,NULL,1000999,1,'healthy',42,1797691446,'测试通过（仙逆）取到 5 条（42 ms）',1797690814,1797692031);
/*!40000 ALTER TABLE `qf_api_list` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_attach`
--

DROP TABLE IF EXISTS `qf_attach`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_attach` (
  `attach_id` int NOT NULL AUTO_INCREMENT,
  `attach_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '文件名',
  `attach_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '路径',
  `attach_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '类型',
  `attach_size` int NOT NULL DEFAULT '0' COMMENT '大小',
  `attach_admin` int NOT NULL DEFAULT '0' COMMENT '用户',
  `attach_status` int NOT NULL DEFAULT '0' COMMENT '状态',
  `attach_createtime` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `attach_updatetime` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`attach_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='附件表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_attach`
--

LOCK TABLES `qf_attach` WRITE;
/*!40000 ALTER TABLE `qf_attach` DISABLE KEYS */;
/*!40000 ALTER TABLE `qf_attach` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_auth`
--

DROP TABLE IF EXISTS `qf_auth`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_auth` (
  `auth_id` bigint NOT NULL AUTO_INCREMENT COMMENT '权限ID',
  `auth_group` int NOT NULL DEFAULT '0' COMMENT '权限管理组',
  `auth_node` int NOT NULL DEFAULT '0' COMMENT '功能ID',
  `auth_status` int NOT NULL DEFAULT '0' COMMENT '1被禁用',
  `auth_createtime` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `auth_updatetime` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`auth_id`) USING BTREE,
  KEY `role_group` (`auth_group`) USING BTREE,
  KEY `role_auth` (`auth_node`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='权限表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_auth`
--

LOCK TABLES `qf_auth` WRITE;
/*!40000 ALTER TABLE `qf_auth` DISABLE KEYS */;
/*!40000 ALTER TABLE `qf_auth` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_conf`
--

DROP TABLE IF EXISTS `qf_conf`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_conf` (
  `conf_id` int NOT NULL AUTO_INCREMENT,
  `conf_key` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '参数名',
  `conf_value` text CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci COMMENT '参数值',
  `conf_title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT '' COMMENT '参数名称',
  `conf_desc` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT '' COMMENT '参数描述',
  `conf_int` int NOT NULL DEFAULT '0' COMMENT '参数到期',
  `conf_spec` int NOT NULL DEFAULT '0' COMMENT '文本类型',
  `conf_content` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '单选多选等文本类型的数据集',
  `conf_type` int NOT NULL DEFAULT '0' COMMENT '配置分类 ',
  `conf_status` int NOT NULL DEFAULT '0' COMMENT '显示隐藏 0是隐藏',
  `conf_sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `conf_system` int NOT NULL DEFAULT '0' COMMENT '1为系统参数，请勿删除',
  `conf_createtime` int NOT NULL DEFAULT '0',
  `conf_updatetime` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`conf_id`) USING BTREE,
  KEY `conf_key` (`conf_key`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=119 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_conf`
--

LOCK TABLES `qf_conf` WRITE;
/*!40000 ALTER TABLE `qf_conf` DISABLE KEYS */;
INSERT INTO `qf_conf` VALUES (1,'app_name','四里全网搜','网站名称','',0,0,NULL,0,1,99,1,0,1725411498),(2,'upload_max_file','4097152','最大文件上传限制','',0,0,NULL,2,1,0,1,0,1617352067),(3,'upload_file_type','csv,xlsx','允许文件上传类型','',0,0,NULL,2,1,0,1,0,1617351959),(4,'upload_max_image','2097152','最大图片上传限制','',0,0,NULL,2,1,0,1,0,1617351961),(5,'upload_image_type','jpg,png,gif,jpeg,bmp','允许上传图片类型','',0,0,NULL,2,1,0,1,0,1617351964),(21,'logo','','网站LOGO','方形LOGO，最佳显示尺寸为80*80像素',0,4,NULL,0,1,93,1,1711636952,1725006864),(22,'quark_cookie','','夸克Cookie','',0,0,NULL,4,1,0,1,1712114435,1712114652),(23,'qcode','','群二维码','前台加入群聊开关；有图显示按钮，无图不显示',0,4,NULL,3,1,80,1,1712451616,1725326400),(24,'app_description','','SEO描述','',0,1,NULL,9,1,996,1,1712451778,1725411481),(25,'quark_banned','失效,年会员,空间容量,微信,微信群,全网资源,影视资源,扫码,最新资源,公众号,IMG_,资源汇总,緑铯粢源,.url,网盘推广,大额优惠券,资源文档,dy8.xyz,妙妙屋,资源合集,kkdm','广告词','出现这些词的资源，转存时删除；格式如：影视资源,年会员',0,1,NULL,4,1,999,1,1714035639,1723795683),(26,'Authorization','','阿里Authorization','此版本用不着',0,0,NULL,4,1,0,1,1722010465,1722010465),(27,'mp4_online','0','在线观看资源','此版本用不着',0,2,'开启=>1\n关闭=>0',4,1,0,1,1723014926,1723014926),(28,'search_type','0','搜索模式','精准搜索：只有查包含关键词的；模糊搜索：关键词顺序可乱但必须都包含；分词搜索：只要满足其中一个字就会搜索到',0,2,'精准搜索=>0\n模糊搜索=>1\n分词搜索=>2',1,1,0,1,1724493746,1724494058),(29,'app_keywords','','SEO关键词','网站关键词，有利于对整站的SEO优化',0,1,NULL,9,1,998,1,1725006403,1725411476),(30,'app_title','','SEO标题','',0,0,NULL,9,1,999,1,1725006679,1725325013),(31,'app_subname','','网站宣传语','免费分享百万级网盘资源，致力打造顶尖网盘搜索引擎，让您畅享资源无忧！',0,0,NULL,0,1,94,1,1725006792,1725006869),(32,'home_bg','','大图背景','',0,4,'',3,1,75,1,1725007588,1725007613),(33,'home_background',NULL,'背景颜色','默认：#fafafa',0,7,NULL,3,1,74,1,1725007770,1725027349),(34,'footer_dec','改好','底部介绍','示例：声明：本站是网盘索引系统,所有内容均来自互联网所提供的公开引用资源，未提供资源上传、存储服务。',0,1,NULL,0,1,90,1,1725025185,1725325534),(35,'footer_copyright','','底部版权','示例：© 2024 XX搜剧 Powered by <a href=\"https://www.XXXXX.com/\" target=\"_blank\">XX导航</a>',0,1,NULL,0,1,89,1,1725025262,1725325624),(36,'home_color',NULL,'文字颜色','默认文字颜色：#000000',0,7,NULL,3,1,73,1,1725027432,1725027445),(37,'home_theme',NULL,'主题色','默认：#1e80ff',0,7,NULL,3,1,72,1,1725027499,1725027504),(38,'other_background',NULL,'其它元素背景','搜索框及其它元素北背景色 默认：#ffffff',0,7,NULL,3,1,71,1,1725028468,1725028478),(39,'ranking_type','0','显示模式','',0,2,'无图模式=>0\n有图模式=>1',3,1,79,1,1725159933,1725160022),(40,'ranking_num','10','排行榜数量','下次更新生效；排行榜数据每12个小时更新一次；右上角清除缓存立即生效',0,0,NULL,3,1,78,1,1725160003,1725171288),(41,'home_css','','自定义CSS','直接写css样式就行',0,1,NULL,3,1,70,1,1725324697,1725324697),(42,'seo_statistics','','统计代码','直接填写统计代码即可，如51LA： <script charset=\"UTF-8\" id=\"XXXXX\" src=\"//sdk.51.la/js-sdk-pro.min.js\"></script> 	<script>LA.init({id:\"XXXXX\",ck:\"XXXX\",hashMode:true})</script>',0,1,NULL,9,1,995,1,1725325341,1725411486),(43,'app_icon','','网站icon','',0,4,NULL,0,1,92,1,1725326071,1725326071),(44,'app_demand','0','提交需求','前台是否开启此功能 ；  默认开启',0,2,'开启=>0\n关闭=>1',3,1,81,1,1725326640,1725326707),(45,'app_links','','顶部其他外链','一行一个外链(a标签)：<a href=\"https://www.XXXXX.com/\" target=\"_blank\">更多资源</a>',0,1,NULL,3,1,80,1,1725326838,1725326838),(46,'app_name_hide','0','隐藏网站名称','默认显示：logo包含文字的可以隐藏网站名称',0,2,'显示=>0\n隐藏=>1',0,1,98,1,1725411632,1725411763),(47,'ranking_m_num','6','移动端限制数量','释：移动端最多显示数量',0,0,NULL,3,1,77,1,1725412329,1725412329),(48,'search_tips','','未搜索提示词','为空时默认：未找到，可换个关键词尝试哦~',0,0,NULL,1,1,0,1,1726108804,1726108804),(49,'search_bg','','未搜索提示图','',0,4,NULL,1,1,0,1,1726108851,1726108851),(50,'home_new','1','最新列表','仅无图模式有效',0,2,'开启=>0\n关闭=>1',3,1,79,1,1726299605,1726299605),(51,'home_new_img','','最新图标','',0,4,NULL,3,1,79,1,1726302688,1726302688),(52,'is_quan','1','全网搜','',0,2,'关闭=>0\n开启=>1',1,1,1,1,1729928547,1797467613),(53,'baidu_cookie','','百度Cookie','',0,0,NULL,4,1,89,1,1743145595,1743145595),(54,'quark_file','','夸克默认转存目录','',0,0,NULL,4,1,98,1,1743145595,1743145595),(55,'quark_file_time','','夸克临时资源目录','',0,0,NULL,4,1,97,1,1743145595,1743145595),(56,'baidu_file','','百度默认转存目录','',0,0,NULL,4,1,88,1,1743145595,1743145595),(57,'baidu_file_time','','百度临时资源目录','',0,0,NULL,4,1,87,1,1743145595,1743145595),(58,'ali_file','','阿里默认转存目录','',0,0,NULL,4,1,78,1,1743145595,1743145595),(59,'ali_file_time','','阿里临时资源目录','',0,0,NULL,4,1,77,1,1743145595,1743145595),(60,'uc_cookie','','UcCookie','',0,0,NULL,4,1,69,1,1743145595,1743145595),(61,'uc_file','','UC默认转存目录','',0,0,NULL,4,1,68,1,1743145595,1743145595),(62,'uc_file_time','','UC临时资源目录','',0,0,NULL,4,1,67,1,1743145595,1743145595),(63,'xunlei_cookie','','迅雷Cookie','',0,0,NULL,4,1,59,1,1743149794,1743149794),(64,'xunlei_file','','迅雷默认转存目录','',0,0,NULL,4,1,58,1,1743149819,1743149819),(65,'xunlei_file_time','','迅雷临时资源目录','',0,0,NULL,4,1,57,1,1743149860,1743149860),(66,'api_key','','接口api_key','个别接口需要此参数方可调用',0,0,NULL,1,1,0,1,1743154753,1743154753),(67,'pc_type','0','PC端访问方式','跳转：直接通过链接访问；扫码：提示用户用手机扫码访问',0,2,'跳转+扫码=>0\n仅跳转=>1\n仅扫码=>2',3,1,90,1,1744861402,1744861423),(68,'is_quan_type','1','全网搜模式','第三方直链: 直接展示第三方接口的资源',0,2,'转存分享=>0\n第三方直链=>1',1,1,1,1,1744882575,1797467613),(69,'is_quan_zc','0','检测资源','开启后全网搜将会过滤失效的资源；仅支持夸克',0,2,'开启=>1\n关闭=>0',1,1,1,1,1744882765,1797467613),(70,'ban_keywords','','关键词屏蔽','屏蔽搜索关键词，如：庆余年,凡人修仙传',0,1,NULL,1,1,1,1,1755842460,1755842580),(71,'share_expire_days','1','','',0,0,'',1,1,0,0,1797464071,1797464071),(72,'transfer_keep_days','7','','',0,0,'',1,1,0,0,1797464071,1797464071),(73,'keepalive_enable','1','','',0,0,'',1,0,0,0,1797464245,1797464245),(74,'keepalive_hours','24','','',0,0,'',1,0,0,0,1797464245,1797464245),(75,'keepalive_last','{\"time\":1797613037,\"total\":1,\"ok\":1,\"bad\":0,\"renewed\":0,\"items\":[{\"id\":1,\"name\":\"夸克1380\",\"type\":0,\"ok\":true,\"msg\":\"探活通过（目录 15 项）\",\"renewed\":false}]}','','',0,0,'',1,0,0,0,1797464251,1797464251),(76,'api_timeout','3','','',0,0,'',1,0,0,0,1797470874,1797655708),(77,'api_threads','8','','',0,0,'',1,0,0,0,1797470874,1797655708),(78,'plugin_timeout','6','','',0,0,'',1,0,0,0,1797470874,1797655708),(79,'plugin_threads','6','','',0,0,'',1,0,0,0,1797470874,1797655708),(80,'tg_enable','1','','',0,0,'',1,0,0,0,1797470874,1797655708),(81,'tg_timeout','6','','',0,0,'',1,0,0,0,1797470874,1797655708),(82,'tg_threads','6','','',0,0,'',1,0,0,0,1797470874,1797655708),(83,'api_proxy','https://pansou-fwd.1225234090.workers.dev/','','',0,0,'',1,0,0,0,1797470874,1797655708),(84,'plugin_proxy','','','',0,0,'',1,0,0,0,1797470874,1797655708),(85,'tg_proxy','','','',0,0,'',1,0,0,0,1797470874,1797655708),(86,'mail_auth_code','zmovboqmijqodcje','邮件授权码','用户需求汇总邮件发信邮箱的 SMTP 授权码',0,0,NULL,4,0,0,0,1797483859,1797483859),(87,'search_use_panport','1','','',0,0,'',1,1,0,0,1797512137,1797512137),(88,'search_use_xinyue','1','','',0,0,'',1,1,0,0,1797512160,1797512160),(89,'search_order','panport','','',0,0,'',1,1,0,0,1797512170,1797512170),(90,'transfer_avg_sec','12','','',0,0,'',1,0,0,0,1797515131,1797694715),(91,'search_types','0,2,3,4','','',0,0,'',1,1,0,0,0,0),(92,'search_max_per_type','20','','',0,0,'',1,1,0,0,0,0),(93,'search_min_len','1','','',0,0,'',1,1,0,0,0,0),(94,'api_rate_limit','10','','',0,0,'',1,1,0,0,0,0),(95,'api_ip_concurrency','5','','',0,0,'',1,1,0,0,0,0),(96,'purify_output','1','','',0,0,'',1,1,0,0,0,0),(97,'block_input','1','','',0,0,'',1,1,0,0,0,0),(98,'sensitive_words','','','',0,0,'',1,1,0,0,0,0),(99,'res_cache_minutes','10','','',0,0,'',1,1,0,0,0,0),(100,'clean_enabled','0','','',0,0,'',1,1,0,0,0,0),(101,'clean_keywords','失效,年会员,空间容量,微信,微信群,全网资源,影视资源,扫码,最新资源,公众号,IMG_,资源汇总,緑铯粢源,.url,网盘推广,大额优惠券,资源文档,dy8.xyz,妙妙屋,资源合集,kkdm','','',0,0,'',1,1,0,0,0,0),(102,'clean_exts','','','',0,0,'',1,1,0,0,0,0),(103,'clean_mode','AND','','',0,0,'',1,1,0,0,0,0),(104,'title_match_mode','strict','','',0,0,'',1,1,0,0,0,0),(105,'panport_fallback_key','','','',0,0,'',1,1,0,0,0,0),(106,'panport_transfer_key','','','',0,0,'',1,1,0,0,0,0),(107,'notify_webhook','','','',0,0,'',1,1,0,0,0,0),(108,'mobile_cookie','','','',0,0,'',1,1,0,0,0,0),(109,'transfer_use_panport','0','','',0,0,'',1,1,0,0,0,0),(110,'transfer_use_xinyue','1','','',0,0,'',1,1,0,0,0,0),(111,'transfer_order','xinyue','','',0,0,'',1,1,0,0,0,0),(112,'keepalive_daily_enable','0','','',0,0,'',1,0,0,0,1797527608,1797527608),(113,'keepalive_daily_links','','','',0,0,'',1,0,0,0,1797527608,1797527608),(114,'xy_hc_recheck_at','1797695234','','',0,0,NULL,0,0,0,0,0,0),(115,'xy_hc_keyword','仙逆,庆余年,疾风劲草','','',0,0,'',1,0,0,0,1797631926,1797692355),(117,'xy_source_tab_order','tg,html,api','','',0,0,'',1,0,0,0,1797665974,1797691629),(118,'xy_plugin_autosync','aipan,duoduo,hdmoli,pansou,jutoushe,labi,libvio,susu,wanou,zhizhen,clxiong,djgou,huban,muou,nsgame,ouge,shandian,yunsou,cldi,clmao,cyg,gying,hunhepan,nyaa,pansearch,thepiratebay,xb6v,xdpan,xiaozhang,u3c3,doc','','',0,0,'',1,0,0,0,1797667669,1797683177);
/*!40000 ALTER TABLE `qf_conf` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_days`
--

DROP TABLE IF EXISTS `qf_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_days` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '',
  `time` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_days`
--

LOCK TABLES `qf_days` WRITE;
/*!40000 ALTER TABLE `qf_days` DISABLE KEYS */;
/*!40000 ALTER TABLE `qf_days` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_feedback`
--

DROP TABLE IF EXISTS `qf_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_feedback` (
  `id` int NOT NULL AUTO_INCREMENT,
  `content` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '提交IP',
  `create_time` int NOT NULL DEFAULT '0',
  `update_time` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_feedback`
--

LOCK TABLES `qf_feedback` WRITE;
/*!40000 ALTER TABLE `qf_feedback` DISABLE KEYS */;
INSERT INTO `qf_feedback` VALUES (2,'测试123','172.71.151.63',1797610733,1797610733);
/*!40000 ALTER TABLE `qf_feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_group`
--

DROP TABLE IF EXISTS `qf_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_group` (
  `group_id` int NOT NULL AUTO_INCREMENT,
  `group_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '管理组名称',
  `group_desc` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '管理组描述',
  `group_status` int NOT NULL DEFAULT '0' COMMENT '1被禁用',
  `group_createtime` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `group_updatetime` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`group_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='管理组表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_group`
--

LOCK TABLES `qf_group` WRITE;
/*!40000 ALTER TABLE `qf_group` DISABLE KEYS */;
INSERT INTO `qf_group` VALUES (1,'超级管理员','不允许删除',0,0,1575903468);
/*!40000 ALTER TABLE `qf_group` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_log`
--

DROP TABLE IF EXISTS `qf_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ip` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `domain` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `update_time` int NOT NULL DEFAULT '0',
  `create_time` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_log`
--

LOCK TABLES `qf_log` WRITE;
/*!40000 ALTER TABLE `qf_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `qf_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_node`
--

DROP TABLE IF EXISTS `qf_node`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_node` (
  `node_id` int NOT NULL AUTO_INCREMENT COMMENT '功能ID',
  `node_title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '功能名称',
  `node_desc` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '功能描述',
  `node_module` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'api' COMMENT '模块',
  `node_controller` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '控制器',
  `node_action` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT '方法',
  `node_pid` int NOT NULL DEFAULT '0' COMMENT '父ID',
  `node_order` int NOT NULL DEFAULT '0' COMMENT '排序ID',
  `node_show` int NOT NULL DEFAULT '1' COMMENT '1显示到菜单',
  `node_icon` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '图标',
  `node_extend` text CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci COMMENT '扩展数据',
  `node_status` int NOT NULL DEFAULT '0' COMMENT '1被禁用',
  `node_createtime` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `node_updatetime` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`node_id`) USING BTREE,
  KEY `auth_pid` (`node_pid`) USING BTREE,
  KEY `node_module` (`node_module`) USING BTREE,
  KEY `node_controller` (`node_controller`) USING BTREE,
  KEY `node_action` (`node_action`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=120 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='功能节点表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_node`
--

LOCK TABLES `qf_node` WRITE;
/*!40000 ALTER TABLE `qf_node` DISABLE KEYS */;
INSERT INTO `qf_node` VALUES (1,'概况','','qfadmin','index','index',0,999,1,'el-icon-house',NULL,0,0,1620874188),(2,'运营人员','','qfadmin','','',3,0,1,'el-icon-user',NULL,0,0,1618302083),(3,'系统','','qfadmin','','',0,0,1,'el-icon-data-board',NULL,0,0,1618301765),(4,'配置','','qfadmin','','',0,0,1,'el-icon-setting',NULL,0,1617269862,1712241481),(100,'管理员列表','','qfadmin','admin','index',2,0,1,'el-icon-user','',0,0,1618794624),(101,'用户组管理','','qfadmin','group','index',2,0,1,'',NULL,0,0,1617246287),(102,'参数配置','','qfadmin','conf','index',4,5,1,'el-icon-set-up','',0,0,1617350626),(104,'菜单管理','','qfadmin','node','index',4,6,1,'el-icon-s-operation','',0,0,1617350880),(105,'附件管理','','qfadmin','attach','index',4,4,1,'el-icon-connection','',0,0,1617345521),(106,'清理数据','','qfadmin','system','clean',0,0,0,'','',0,0,1797447548),(107,'基础设置','','qfadmin','conf','base',3,5,1,'el-icon-s-operation','',0,0,1617773467),(108,'资源','','qfadmin','','',0,1,1,'el-icon-files',NULL,0,1622538526,1711117979),(109,'资源管理','','qfadmin','source','index',108,10,1,'el-icon-folder-opened',NULL,0,1622538567,1726190121),(112,'账号管理','','qfadmin','source','deposit',108,1,1,'el-icon-crop',NULL,0,1712112542,1726195575),(113,'资源日志','','qfadmin','source','log',108,8,1,'el-icon-discover',NULL,0,1712208103,1726195583),(114,'用户需求','','qfadmin','source','feedback',108,1,1,'el-icon-edit',NULL,0,1712230638,1712230717),(118,'分类管理','','qfadmin','source','category',108,9,1,'el-icon-s-operation',NULL,0,1716363477,1726190129),(119,'接口配置','','qfadmin','source','apilist',108,1,1,'el-icon-link',NULL,0,1747119102,1747119102);
/*!40000 ALTER TABLE `qf_node` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_pan_account`
--

DROP TABLE IF EXISTS `qf_pan_account`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_pan_account` (
  `account_id` int NOT NULL AUTO_INCREMENT,
  `pan_type` tinyint NOT NULL DEFAULT '0',
  `account_name` varchar(100) NOT NULL DEFAULT '',
  `credential` text,
  `default_dir` varchar(255) NOT NULL DEFAULT '',
  `default_dir_name` varchar(255) NOT NULL DEFAULT '',
  `temp_dir` varchar(255) NOT NULL DEFAULT '',
  `temp_dir_name` varchar(255) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT '0',
  `status` tinyint NOT NULL DEFAULT '0',
  `check_status` tinyint NOT NULL DEFAULT '0',
  `check_msg` varchar(255) NOT NULL DEFAULT '',
  `check_time` int NOT NULL DEFAULT '0',
  `create_time` int NOT NULL DEFAULT '0',
  `update_time` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_pan_account`
--

LOCK TABLES `qf_pan_account` WRITE;
/*!40000 ALTER TABLE `qf_pan_account` DISABLE KEYS */;
INSERT INTO `qf_pan_account` VALUES (1,0,'夸克1380','ctoken=pkcmT-fhxjmonRd51e824C_t; b-user-id=aa07e4f5-009f-35d4-3668-e769b0cb41b6; grey-id=c8e321c8-9a69-1d08-cfdb-76e93cf30802; grey-id.sig=b7xDgdOIxJjB2lK9M7HtrRU7BBYjnZDOtkz1ibA571s; isQuark=true; isQuark.sig=hUgqObykqFom5Y09bll94T1sS9abT1X-4Df_lzgl8nM; _UP_A4A_11_=wba291abdb564674be2a2fe3419d06f4; __wpkreporterwid_=d321c46b-30a1-4b61-93ab-fa5160b88907; web-grey-id=b4408937-c1c4-694c-2c71-13585fd62af4; web-grey-id.sig=bhmG2l0qrSaRF16t5iXh115tUk96ua5sJKmdIGV-HmY; b-user-id=aa07e4f5-009f-35d4-3668-e769b0cb41b6; __sdid=AASw2t6QZn0F6xQsiX5sumIwvBD6T6Cn9bnxVK7FiDgxUMIoyMoBmKgJwjv8/JSZxYCNlZRAikemIhEWTWPHnuYf3xbpbfIL+drCKfSWzc/rSw==; __itrace_wid=d38564a0-503a-4eb2-ac43-b47fdb241494; _c_WBKFRo=LHByZulnvVA9xzKUswdi1CUMvXLtHDMM3areJ8WK; isQuark=true; isQuark.sig=hUgqObykqFom5Y09bll94T1sS9abT1X-4Df_lzgl8nM; _UP_D_=pc; __pus=735f7acf90aaf33a2eb80c9b2fb787f9AARBUxotXFizSAJk6t5VaDd3oSsBbUBd0NJszI/w8FB85+PPLa8RVlWyuWC2qTb7kPasv9lCb/nUKgDUo2sBm0z9; __kp=03a00c00-f9ea-11f1-8906-29b98b8d56c3; __kps=AAS8UWnmRkEAzDa/V1bxTKJ7; __ktd=vWjUcTmQa7NmK3gm7VFu9Q==; __uid=AAS8UWnmRkEAzDa/V1bxTKJ7; __puus=3cf8869a0a6c95a995a844020d35e108AASrX4alF/elvi1XxiU9/vSwvQCUMCHAjODswGA76IKKPIBHiYkw6ZF/GGlbtTuKLLzN4AC5Y3bnJMwa02ZNnVYkj5aJTkSYPp8s1JwyLmYTbu8DICh7pvWz/oIP/M6rR8ebw2jQYwPoHFRNOMIE1qoYtTY2iF1brVa6fPEh4wk58Bf4egRmcehbcQS6BwA0ggbEMlzt3mMKTJ9xrwvMAg4g; isg=BPX1xOYE8pd7MxqPv2UqfZkQBHGvcqmEavEQBHcaMWy7ThVAPsARVxSMnBL4asE8','8a54da2d3a8d4bf3bbe87d4e51bdfa8d','心悦临时','','',1,0,1,'在线校验通过，账号可用（目录 15 项）',1797679223,1797491954,1797509409);
/*!40000 ALTER TABLE `qf_pan_account` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_source`
--

DROP TABLE IF EXISTS `qf_source`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_source` (
  `source_id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '资源名称',
  `url` text COLLATE utf8mb4_general_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '目前用于副标题 搜索',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci COMMENT '内容',
  `page_views` int NOT NULL DEFAULT '0' COMMENT '浏览量',
  `is_time` int NOT NULL DEFAULT '0' COMMENT '0正常 1临时文件',
  `is_user` tinyint NOT NULL DEFAULT '0' COMMENT '状态 0=后台添加 1=用户添加',
  `fid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '夸克标识',
  `is_type` int NOT NULL DEFAULT '0' COMMENT '0夸克网盘 1阿里网盘 2百度网盘 3UC网盘 4迅雷网盘',
  `code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '提取码',
  `is_pure` tinyint NOT NULL DEFAULT '1' COMMENT '1=单链接 0=多串合集',
  `links` text COLLATE utf8mb4_general_ci COMMENT '多串链接原始数据',
  `source_category_id` int NOT NULL DEFAULT '0' COMMENT '分类ID',
  `vod_content` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '资源介绍',
  `remark` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '备注',
  `vod_pic` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '资源图片',
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '状态 0=禁用 1=启用',
  `is_delete` tinyint NOT NULL DEFAULT '0' COMMENT '是否删除 0=正常 1=软删除',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`source_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='会议管理表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_source`
--

LOCK TABLES `qf_source` WRITE;
/*!40000 ALTER TABLE `qf_source` DISABLE KEYS */;
INSERT INTO `qf_source` VALUES (7,'[1]-1duanq1by21p','【百度】https://pan.baidu.com/s/1GRP6wX0pFoSEQuHDmnDtjg?pwd=sili\n【迅雷】https://pan.xunlei.com/s/VOsM_k8hRZswxSsGjHM0rMQcA1?pwd=wiqm\n【移动】https://yun.139.com/shareweb/#/w/i/2w2KJxfUVyc12 提取码：66yt\n【LZY百度】https://pan.baidu.com/s/1eKsK9iPIIVvz4qmmi-4Qgg?pwd=sili\n【LZY夸克】https://pan.quark.cn/s/27c3cb324069\n【LZY迅雷】https://pan.xunlei.com/s/VOxBYzxr2wvWGQuT637x38zHA1 提取码：n6xa','',NULL,15,0,0,NULL,6,'',0,'',0,'','','',1,0,1797482022,1797482969),(9,'[1]-188十本全by水千丞补r+番外by10p','https://pan.baidu.com/s/1KkLoZMi83wjb_6g3dolnQg?pwd=sili\n[1]-188十本全by水千丞补r+番外by10p	\"【名字】[1]-188十本全by水千丞补r+番外by10p\n【教程】https://sili.cc.cd/rule\n','',NULL,3,0,0,NULL,2,'',0,'',0,'','','',1,0,1797482743,1797483107),(10,'[2]-21点牌by10p','https://pan.baidu.com/s/18Cm3izmSw9izXGfeDkHwBw?pwd=sili','78',NULL,1,0,0,'',2,'sili',1,NULL,0,'35','','',1,0,1797483226,1797484989),(11,'[4]-4円by10p','\"【名字】[4]-4円by10p\n【教程】https://sili.cc.cd/rule\n\n【百度】https://pan.baidu.com/s/1s6O36yMaqqOmO-oh38gjLQ?pwd=sili\n【迅雷】https://pan.xunlei.com/s/VOsM_jQaPyG9GOqZxYBeA5oIA1?pwd=wyhp\n【移动】https://yun.139.com/shareweb/#/w/i/2w2KK0hW34uvy  提取码：sk3x\n【LZY百度】https://pan.baidu.com/s/1ik414RznU2ruFuuEOFtKsQ?pwd=sili\n【LZY夸克】https://pan.quark.cn/s/d3c40f59489d\n【LZY迅雷】https://pan.xunlei.com/s/VOxBZ0qjvY5EMUV19opjSJQ5A1  提取码：j3gu\"\n','',NULL,7,0,0,NULL,6,'',0,'',7,'','','',1,0,1797486498,1797486498),(12,'[A]-a7by7p','\"【名字】[A]-a7by7p\n【教程】https://sili.cc.cd/rule\n\n【百度】https://pan.baidu.com/s/1T6vqYoOkoVSNtzYQ94Xpmg?pwd=sili\n【迅雷】https://pan.xunlei.com/s/VOsM_gYkJj-8EUh4KI3KR5yOA1?pwd=dukr\n【移动】https://yun.139.com/shareweb/#/w/i/2w2KK0hVXTwb4  提取码：uzqa\n【LZY百度】https://pan.baidu.com/s/1EIDzzQHK4JvPscVAz1t3QA?pwd=sili\n【LZY夸克】https://pan.quark.cn/s/3a33d8e15c17\n【LZY迅雷】https://pan.xunlei.com/s/VOxBZ0VC2wvWGQuT637x39f4A1  提取码：pnyi\"\n','',NULL,0,0,0,NULL,6,'',0,'[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1T6vqYoOkoVSNtzYQ94Xpmg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOsM_gYkJj-8EUh4KI3KR5yOA1?pwd=dukr\",\"code\":\"dukr\"},{\"label\":\"移动\",\"url\":\"https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KK0hVXTwb4\",\"code\":\"uzqa\"},{\"label\":\"LZY百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1EIDzzQHK4JvPscVAz1t3QA?pwd=sili\",\"code\":\"sili\"},{\"label\":\"LZY夸克\",\"url\":\"https:\\/\\/pan.quark.cn\\/s\\/3a33d8e15c17\",\"code\":\"\"},{\"label\":\"LZY迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOxBZ0VC2wvWGQuT637x39f4A1\",\"code\":\"pnyi\"}]',7,'','','',1,0,1797489509,1797489509),(24,'欢乐家长群2 (2025) 4K 全40集','https://pan.quark.cn/s/906c6a5593d4','','https://pan.quark.cn/s/b23715addddb',0,1,0,'1daeca47201841098aa3e6ced7051146',0,NULL,1,NULL,0,'','','',1,0,1797517844,1797696598),(30,'云初令','https://pan.quark.cn/s/1e559db2e0e7','','https://pan.quark.cn/s/1af262a1e905',0,1,0,'d9e8cbf02f354e40a5b30a7f5c8375d0',0,NULL,1,NULL,0,'','','',1,0,1797520458,1797698472),(32,'云初令','https://pan.quark.cn/s/c8e57e1c6b7a','','https://pan.quark.cn/s/8124a9587558',0,1,0,'6223d8efecde4ca1a23d59fba59738bb',0,NULL,1,NULL,0,'','','',1,0,1797520480,1797698472),(33,'【原盘】破地狱 (2025) 1080P REMUX 国粤多音轨 中字内嵌字幕','https://pan.quark.cn/s/6febdc23a68b','','https://pan.quark.cn/s/d1265e6b9625',0,1,0,'805a3c31a9164626946e2f41dcc1229d',0,NULL,1,NULL,0,'','','',1,0,1797520497,1797695240),(34,'云初令','https://pan.quark.cn/s/7f093d50714e','','https://pan.quark.cn/s/7db9f89fe7cb',0,1,0,'0d5cfe656c5b4cfeacc2e3c8b970b71c',0,NULL,1,NULL,0,'','','',1,0,1797520538,1797698472),(40,'此刻的生活','https://pan.quark.cn/s/d22b6381581c','','https://pan.quark.cn/s/7c342189b618',9,1,0,'85be0bd7e90e4e2d9a28a973a2a49206',0,NULL,1,NULL,0,'','','',1,0,1797520898,1797695823),(47,'今天是太阳雨','https://pan.quark.cn/s/e5c07cab43b8','','https://pan.quark.cn/s/713d0a6ac9c8',4,1,0,'66eafbf1784640cba6f577f2fa526897',0,NULL,1,NULL,0,'','','',1,0,1797522518,1797692269),(49,'唐朝诡事录之西行 [2024]【40集全】|壹零','https://pan.quark.cn/s/2b228370fdc5','','https://pan.quark.cn/s/61a25ed80a0e',0,1,0,'6579b0278d2142b3838c1d6aeccea2b5',0,NULL,1,NULL,0,'','','',1,0,1797583716,1797605334),(50,'奥本海默 Oppenheimer','https://pan.quark.cn/s/2cd4465e4c81','','https://pan.quark.cn/s/be03054eed60',0,1,0,'dfc4b435649c4eb89f350940d74b01d2',0,NULL,1,NULL,0,'','','',1,0,1797656299,1797665598),(51,'月光骑士 Moon Knight','https://pan.quark.cn/s/0ea63d79fd27','','https://pan.quark.cn/s/3d556c0e8aa3',0,1,0,'0c2e26623d7a4a138e673514aac8e359',0,NULL,1,NULL,0,'','','',1,0,1797656307,1797656307),(52,'【标题】：长相思 第一季 (2023)','https://pan.quark.cn/s/834bd0771f34','','https://pan.quark.cn/s/3d7aceb4399b',0,1,0,'5584269252c2447c8ee26001268a6fdf',0,NULL,1,NULL,0,'','','',1,0,1797664666,1797693816),(53,'多喜一家人 29 4K','https://pan.quark.cn/s/896594da4082','','https://pan.quark.cn/s/e5a77c59fc08',0,1,0,'89a85b3854954750a640474550979a82',0,NULL,1,NULL,0,'','','',1,0,1797694715,1797698356);
/*!40000 ALTER TABLE `qf_source` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_source_category`
--

DROP TABLE IF EXISTS `qf_source_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_source_category` (
  `source_category_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '分类名称',
  `image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` int NOT NULL DEFAULT '0' COMMENT '状态',
  `is_sys` int NOT NULL DEFAULT '0' COMMENT '1时不能删除',
  `is_update` int NOT NULL DEFAULT '1' COMMENT '0不更新 1更新',
  `is_type` int NOT NULL DEFAULT '0' COMMENT '0网络, 1本地',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`source_category_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='文章分类表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_source_category`
--

LOCK TABLES `qf_source_category` WRITE;
/*!40000 ALTER TABLE `qf_source_category` DISABLE KEYS */;
INSERT INTO `qf_source_category` VALUES (1,'短剧','',999,0,1,1,0,1725114376,1726299215),(2,'电影','',998,0,1,1,0,1725114387,1726303157),(3,'电视剧','',997,0,1,1,0,1725114393,1726303158),(4,'动漫','',996,0,1,1,0,1725114400,1726303159),(5,'综艺','',995,0,1,1,0,1725114408,1726303160),(6,'作者合集','',0,0,0,1,0,1797445819,1797445819),(7,'本地','',1000,1,0,0,0,1797483938,1797483938);
/*!40000 ALTER TABLE `qf_source_category` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_source_fail`
--

DROP TABLE IF EXISTS `qf_source_fail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_source_fail` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `source_log_id` int NOT NULL DEFAULT '0',
  `idx` int NOT NULL DEFAULT '0',
  `url` varchar(500) NOT NULL DEFAULT '',
  `title` varchar(500) NOT NULL DEFAULT '',
  `code` varchar(100) NOT NULL DEFAULT '',
  `reason` varchar(255) NOT NULL DEFAULT '',
  `raw` text,
  `create_time` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `source_log_id` (`source_log_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_source_fail`
--

LOCK TABLES `qf_source_fail` WRITE;
/*!40000 ALTER TABLE `qf_source_fail` DISABLE KEYS */;
/*!40000 ALTER TABLE `qf_source_fail` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_source_log`
--

DROP TABLE IF EXISTS `qf_source_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_source_log` (
  `source_log_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT '' COMMENT '转存任务名称',
  `total_num` int NOT NULL DEFAULT '0' COMMENT '转存总数',
  `new_num` int NOT NULL DEFAULT '0' COMMENT '新增数',
  `update_num` int NOT NULL DEFAULT '0' COMMENT '更新数(更新资源地址)',
  `skip_num` int NOT NULL DEFAULT '0' COMMENT '重复跳过数',
  `fail_num` int NOT NULL DEFAULT '0' COMMENT '失败数',
  `fail_dec` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL COMMENT '失败原因',
  `payload` longtext COMMENT '任务原始数据(JSON)，用于重试',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  `end_time` int NOT NULL DEFAULT '0' COMMENT '结束时间',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '0进行中 1完成 2中断 3暂停 4已取消',
  `sourcelog_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`source_log_id`) USING BTREE
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb3 ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_source_log`
--

LOCK TABLES `qf_source_log` WRITE;
/*!40000 ALTER TABLE `qf_source_log` DISABLE KEYS */;
INSERT INTO `qf_source_log` VALUES (1,'批量转入链接',1,0,0,0,1,'资源地址格式有误',NULL,1797422730,1797422730,1797422730,1,1),(5,'批量转入链接',1,1,0,0,0,'','{\"type\":\"import\",\"cat\":0,\"total\":1,\"rows\":[{\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1GRP6wX0pFoSEQuHDmnDtjg?pwd=sili\",\"title\":\"[1]-1duanq1by21p\",\"code\":\"sili\",\"category_name\":\"\",\"raw_link\":\"\\\"【名字】[1]-1duanq1by21p\\n【教程】https:\\/\\/sili.cc.cd\\/rule\\n\\n【百度】https:\\/\\/pan.baidu.com\\/s\\/1GRP6wX0pFoSEQuHDmnDtjg?pwd=sili\\n【迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOsM_k8hRZswxSsGjHM0rMQcA1?pwd=wiqm\\n【uc】1\\n【移动】https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KJxfUVyc12    提取码：66yt\\n【LZY百度】https:\\/\\/pan.baidu.com\\/s\\/1eKsK9iPIIVvz4qmmi-4Qgg?pwd=sili\\n【LZY夸克】https:\\/\\/pan.quark.cn\\/s\\/27c3cb324069\\n【LZY迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOxBYzxr2wvWGQuT637x38zHA1  提取码：n6xa\\\"\\n\",\"pure\":0,\"links\":[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1GRP6wX0pFoSEQuHDmnDtjg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOsM_k8hRZswxSsGjHM0rMQcA1?pwd=wiqm\",\"code\":\"wiqm\"},{\"label\":\"移动\",\"url\":\"https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KJxfUVyc12\",\"code\":\"66yt\"},{\"label\":\"LZY百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1eKsK9iPIIVvz4qmmi-4Qgg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"LZY夸克\",\"url\":\"https:\\/\\/pan.quark.cn\\/s\\/27c3cb324069\",\"code\":\"\"},{\"label\":\"LZY迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOxBYzxr2wvWGQuT637x38zHA1\",\"code\":\"n6xa\"}]}]}',1797481631,1797482022,1797482022,1,0),(6,'批量转入链接',1,0,0,1,0,'重复跳过转存','{\"type\":\"import\",\"cat\":0,\"total\":1,\"rows\":[{\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1GRP6wX0pFoSEQuHDmnDtjg?pwd=sili\",\"title\":\"[1]-1duanq1by21p\",\"code\":\"sili\",\"category_name\":\"\",\"raw_link\":\"\\\"【名字】[1]-1duanq1by21p\\n【教程】https:\\/\\/sili.cc.cd\\/rule\\n\\n【百度】https:\\/\\/pan.baidu.com\\/s\\/1GRP6wX0pFoSEQuHDmnDtjg?pwd=sili\\n【迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOsM_k8hRZswxSsGjHM0rMQcA1?pwd=wiqm\\n【uc】1\\n【移动】https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KJxfUVyc12    提取码：66yt\\n【LZY百度】https:\\/\\/pan.baidu.com\\/s\\/1eKsK9iPIIVvz4qmmi-4Qgg?pwd=sili\\n【LZY夸克】https:\\/\\/pan.quark.cn\\/s\\/27c3cb324069\\n【LZY迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOxBYzxr2wvWGQuT637x38zHA1  提取码：n6xa\\\"\\n\",\"pure\":0,\"links\":[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1GRP6wX0pFoSEQuHDmnDtjg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOsM_k8hRZswxSsGjHM0rMQcA1?pwd=wiqm\",\"code\":\"wiqm\"},{\"label\":\"移动\",\"url\":\"https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KJxfUVyc12\",\"code\":\"66yt\"},{\"label\":\"LZY百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1eKsK9iPIIVvz4qmmi-4Qgg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"LZY夸克\",\"url\":\"https:\\/\\/pan.quark.cn\\/s\\/27c3cb324069\",\"code\":\"\"},{\"label\":\"LZY迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOxBYzxr2wvWGQuT637x38zHA1\",\"code\":\"n6xa\"}]}]}',1797482416,1797482418,1797482418,1,0),(7,'批量转入链接',1,1,0,0,0,NULL,'{\"type\":\"import\",\"cat\":0,\"total\":1,\"rows\":[{\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1KkLoZMi83wjb_6g3dolnQg?pwd=sili\",\"title\":\"[1]-188十本全by水千丞补r+番外by10p\",\"code\":\"sili\",\"category_name\":\"\",\"raw_link\":\"\\\"【名字】[1]-188十本全by水千丞补r+番外by10p\\n【教程】https:\\/\\/sili.cc.cd\\/rule\\n\\n【百度】https:\\/\\/pan.baidu.com\\/s\\/1KkLoZMi83wjb_6g3dolnQg?pwd=sili\\n【迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOsM_jibTzgM5rfiK-DYv_yFA1?pwd=z3a3\\n【移动】https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KKsjXfFQ4h  提取码：kdle\\\"\\n\",\"pure\":0,\"links\":[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1KkLoZMi83wjb_6g3dolnQg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOsM_jibTzgM5rfiK-DYv_yFA1?pwd=z3a3\",\"code\":\"z3a3\"},{\"label\":\"移动\",\"url\":\"https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KKsjXfFQ4h\",\"code\":\"kdle\"}]}]}',1797482451,1797482451,1797482451,1,0),(8,'批量转入链接',1,1,0,0,0,NULL,'{\"type\":\"import\",\"cat\":0,\"total\":1,\"rows\":[{\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1KkLoZMi83wjb_6g3dolnQg?pwd=sili\",\"title\":\"[1]-188十本全by水千丞补r+番外by10p\",\"code\":\"sili\",\"category_name\":\"\",\"raw_link\":\"\\\"【名字】[1]-188十本全by水千丞补r+番外by10p\\n【教程】https:\\/\\/sili.cc.cd\\/rule\\n\\n【百度】https:\\/\\/pan.baidu.com\\/s\\/1KkLoZMi83wjb_6g3dolnQg?pwd=sili\\n【迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOsM_jibTzgM5rfiK-DYv_yFA1?pwd=z3a3\\n【移动】https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KKsjXfFQ4h  提取码：kdle\\\"\\n\",\"pure\":0,\"links\":[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1KkLoZMi83wjb_6g3dolnQg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOsM_jibTzgM5rfiK-DYv_yFA1?pwd=z3a3\",\"code\":\"z3a3\"},{\"label\":\"移动\",\"url\":\"https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KKsjXfFQ4h\",\"code\":\"kdle\"}]}]}',1797482742,1797482743,1797482743,1,0),(9,'批量转入链接',1,1,0,0,0,NULL,'{\"type\":\"import\",\"cat\":0,\"total\":1,\"rows\":[{\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/18Cm3izmSw9izXGfeDkHwBw?pwd=sili\",\"title\":\"[2]-21点牌by10p\",\"code\":\"sili\",\"category_name\":\"\",\"raw_link\":\"\\\"【名字】[2]-21点牌by10p\\n【教程】https:\\/\\/sili.cc.cd\\/rule\\n\\n【百度】https:\\/\\/pan.baidu.com\\/s\\/18Cm3izmSw9izXGfeDkHwBw?pwd=sili\\n\",\"pure\":1,\"links\":[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/18Cm3izmSw9izXGfeDkHwBw?pwd=sili\",\"code\":\"sili\"}]}]}',1797483223,1797483226,1797483226,1,0),(10,'批量转入链接',1,1,0,0,0,NULL,'{\"type\":\"import\",\"cat\":7,\"total\":1,\"rows\":[{\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1s6O36yMaqqOmO-oh38gjLQ?pwd=sili\",\"title\":\"[4]-4円by10p\",\"code\":\"sili\",\"category_name\":\"\",\"raw_link\":\"\\\"【名字】[4]-4円by10p\\n【教程】https:\\/\\/sili.cc.cd\\/rule\\n\\n【百度】https:\\/\\/pan.baidu.com\\/s\\/1s6O36yMaqqOmO-oh38gjLQ?pwd=sili\\n【迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOsM_jQaPyG9GOqZxYBeA5oIA1?pwd=wyhp\\n【移动】https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KK0hW34uvy  提取码：sk3x\\n【LZY百度】https:\\/\\/pan.baidu.com\\/s\\/1ik414RznU2ruFuuEOFtKsQ?pwd=sili\\n【LZY夸克】https:\\/\\/pan.quark.cn\\/s\\/d3c40f59489d\\n【LZY迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOxBZ0qjvY5EMUV19opjSJQ5A1  提取码：j3gu\\\"\\n\",\"pure\":0,\"links\":[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1s6O36yMaqqOmO-oh38gjLQ?pwd=sili\",\"code\":\"sili\"},{\"label\":\"迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOsM_jQaPyG9GOqZxYBeA5oIA1?pwd=wyhp\",\"code\":\"wyhp\"},{\"label\":\"移动\",\"url\":\"https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KK0hW34uvy\",\"code\":\"sk3x\"},{\"label\":\"LZY百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1ik414RznU2ruFuuEOFtKsQ?pwd=sili\",\"code\":\"sili\"},{\"label\":\"LZY夸克\",\"url\":\"https:\\/\\/pan.quark.cn\\/s\\/d3c40f59489d\",\"code\":\"\"},{\"label\":\"LZY迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOxBZ0qjvY5EMUV19opjSJQ5A1\",\"code\":\"j3gu\"}]}]}',1797486498,1797486498,1797486498,1,0),(11,'批量转入链接',1,1,0,0,0,NULL,'{\"type\":\"import\",\"cat\":7,\"total\":1,\"rows\":[{\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1T6vqYoOkoVSNtzYQ94Xpmg?pwd=sili\",\"title\":\"[A]-a7by7p\",\"code\":\"sili\",\"category_name\":\"\",\"raw_link\":\"\\\"【名字】[A]-a7by7p\\n【教程】https:\\/\\/sili.cc.cd\\/rule\\n\\n【百度】https:\\/\\/pan.baidu.com\\/s\\/1T6vqYoOkoVSNtzYQ94Xpmg?pwd=sili\\n【迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOsM_gYkJj-8EUh4KI3KR5yOA1?pwd=dukr\\n【移动】https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KK0hVXTwb4  提取码：uzqa\\n【LZY百度】https:\\/\\/pan.baidu.com\\/s\\/1EIDzzQHK4JvPscVAz1t3QA?pwd=sili\\n【LZY夸克】https:\\/\\/pan.quark.cn\\/s\\/3a33d8e15c17\\n【LZY迅雷】https:\\/\\/pan.xunlei.com\\/s\\/VOxBZ0VC2wvWGQuT637x39f4A1  提取码：pnyi\\\"\\n\",\"pure\":0,\"links\":[{\"label\":\"百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1T6vqYoOkoVSNtzYQ94Xpmg?pwd=sili\",\"code\":\"sili\"},{\"label\":\"迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOsM_gYkJj-8EUh4KI3KR5yOA1?pwd=dukr\",\"code\":\"dukr\"},{\"label\":\"移动\",\"url\":\"https:\\/\\/yun.139.com\\/shareweb\\/#\\/w\\/i\\/2w2KK0hVXTwb4\",\"code\":\"uzqa\"},{\"label\":\"LZY百度\",\"url\":\"https:\\/\\/pan.baidu.com\\/s\\/1EIDzzQHK4JvPscVAz1t3QA?pwd=sili\",\"code\":\"sili\"},{\"label\":\"LZY夸克\",\"url\":\"https:\\/\\/pan.quark.cn\\/s\\/3a33d8e15c17\",\"code\":\"\"},{\"label\":\"LZY迅雷\",\"url\":\"https:\\/\\/pan.xunlei.com\\/s\\/VOxBZ0VC2wvWGQuT637x39f4A1\",\"code\":\"pnyi\"}]}]}',1797489509,1797489509,1797489509,1,0);
/*!40000 ALTER TABLE `qf_source_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_token`
--

DROP TABLE IF EXISTS `qf_token`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_token` (
  `token_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT '0' COMMENT '用户ID',
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT 'AccessToken',
  `token_expires` int NOT NULL DEFAULT '0' COMMENT '授权码过期时间',
  `platform` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'all' COMMENT '来源终端',
  `ip` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '登录IP',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '登录时间',
  PRIMARY KEY (`token_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='授权信息表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_token`
--

LOCK TABLES `qf_token` WRITE;
/*!40000 ALTER TABLE `qf_token` DISABLE KEYS */;
/*!40000 ALTER TABLE `qf_token` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qf_user`
--

DROP TABLE IF EXISTS `qf_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qf_user` (
  `user_id` int NOT NULL AUTO_INCREMENT COMMENT 'UID',
  `openid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '微信openid',
  `nickname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '用户昵称',
  `head_pic` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '头像',
  `sex` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0=保密 1=男 2=女',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '0=禁用 1=启用',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '修改时间',
  PRIMARY KEY (`user_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='微信用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qf_user`
--

LOCK TABLES `qf_user` WRITE;
/*!40000 ALTER TABLE `qf_user` DISABLE KEYS */;
/*!40000 ALTER TABLE `qf_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'sili'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
