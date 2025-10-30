-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 27/04/2025 às 20:50
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `banco_imobiliario`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `conjunto`
--

CREATE TABLE `conjunto` (
  `id` int(11) NOT NULL,
  `nome_conjunto` varchar(255) NOT NULL,
  `cor_conjunto` varchar(50) NOT NULL,
  `nome_propriedade` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `conjunto`
--

INSERT INTO `conjunto` (`id`, `nome_conjunto`, `cor_conjunto`, `nome_propriedade`) VALUES
(1, 'Amarelo', 'Amarelo', 'Av Niemeyer'),
(2, 'Rosa', 'Rosa', 'Av Higienopolis'),
(3, 'Amarelo', 'Amarelo', 'Av. Oscar Freire');

-- --------------------------------------------------------

--
-- Estrutura para tabela `game_state`
--

CREATE TABLE `game_state` (
  `id` int(11) NOT NULL,
  `game_reset` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `game_state`
--

INSERT INTO `game_state` (`id`, `game_reset`) VALUES
(1, 0);

-- --------------------------------------------------------

--
-- Estrutura para tabela `game_status`
--

CREATE TABLE `game_status` (
  `id` int(11) NOT NULL,
  `reset_status` tinyint(1) NOT NULL DEFAULT 0,
  `start_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `game_timer`
--

CREATE TABLE `game_timer` (
  `id` int(11) NOT NULL,
  `start_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `remaining_time` int(11) DEFAULT 7200
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `game_timer`
--

INSERT INTO `game_timer` (`id`, `start_time`, `remaining_time`) VALUES
(1, '2024-05-26 04:35:48', 0);

-- --------------------------------------------------------

--
-- Estrutura para tabela `jogadores`
--

CREATE TABLE `jogadores` (
  `id` int(11) NOT NULL,
  `nome_jogador` varchar(100) NOT NULL,
  `sala_id` int(11) DEFAULT NULL,
  `data_entrada` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `jogando`
--

CREATE TABLE `jogando` (
  `id` int(11) NOT NULL,
  `userId` int(11) NOT NULL,
  `nickname` varchar(50) NOT NULL,
  `objetivoId` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `jogando`
--

INSERT INTO `jogando` (`id`, `userId`, `nickname`, `objetivoId`) VALUES
(731, 13, 'Windsor', 4),
(732, 10, 'Monique', 3),
(733, 12, 'Roberto', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `lances`
--

CREATE TABLE `lances` (
  `id` int(11) NOT NULL,
  `leilao_id` int(11) NOT NULL,
  `jogador_id` int(11) NOT NULL,
  `valor` varchar(50) DEFAULT NULL,
  `rodada` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `lance_turnos`
--

CREATE TABLE `lance_turnos` (
  `id` int(11) NOT NULL,
  `leilao_id` int(11) NOT NULL,
  `jogador_id` int(11) NOT NULL,
  `rodada` int(11) NOT NULL,
  `inicio_turno` timestamp NOT NULL DEFAULT current_timestamp(),
  `expirou` tinyint(1) DEFAULT 0,
  `deu_lance` tinyint(1) DEFAULT 0,
  `ativo` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `leilao_participantes`
--

CREATE TABLE `leilao_participantes` (
  `leilao_id` int(11) NOT NULL,
  `jogador_id` int(11) NOT NULL,
  `confirmou` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `leilao_participantes`
--

INSERT INTO `leilao_participantes` (`leilao_id`, `jogador_id`, `confirmou`) VALUES
(511, 13, 0),
(512, 13, 0),
(513, 13, 0);

-- --------------------------------------------------------

--
-- Estrutura para tabela `leiloes`
--

CREATE TABLE `leiloes` (
  `id` int(11) NOT NULL,
  `item` varchar(255) NOT NULL,
  `cor` varchar(50) NOT NULL,
  `propriedade` varchar(255) NOT NULL,
  `lance_minimo` decimal(10,2) NOT NULL,
  `lance_atual` decimal(10,2) DEFAULT 0.00,
  `jogador_lance_id` int(11) DEFAULT NULL,
  `rodada_atual` int(11) DEFAULT 1,
  `status` varchar(50) DEFAULT 'ativo',
  `jogador_vencedor` varchar(255) DEFAULT NULL,
  `total_jogadores_ativos` int(11) DEFAULT 0,
  `total_confirmados` int(11) DEFAULT 0,
  `criador_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `leiloes`
--

INSERT INTO `leiloes` (`id`, `item`, `cor`, `propriedade`, `lance_minimo`, `lance_atual`, `jogador_lance_id`, `rodada_atual`, `status`, `jogador_vencedor`, `total_jogadores_ativos`, `total_confirmados`, `criador_id`) VALUES
(511, 'Rosa', 'Rosa', 'Av Higienopolis', 12323.00, 0.00, NULL, 0, 'pendente', NULL, 3, 0, 13),
(512, 'Rosa', 'Rosa', 'Av Higienopolis', 34343.00, 0.00, NULL, 0, 'pendente', NULL, 3, 0, 13),
(513, 'Amarelo', 'Amarelo', 'Av Niemeyer', 1000000.00, 0.00, NULL, 0, 'pendente', NULL, 3, 0, 13);

-- --------------------------------------------------------

--
-- Estrutura para tabela `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read` tinyint(1) DEFAULT 0,
  `type` varchar(50) NOT NULL DEFAULT 'notification',
  `viewed` tinyint(4) NOT NULL DEFAULT 0,
  `leilao_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `created_at`, `read`, `type`, `viewed`, `leilao_id`) VALUES
(25839, 17, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25840, 9, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25841, 21, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25842, 11, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25843, 22, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25844, 19, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25845, 10, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 1, NULL),
(25846, 12, 'Windsor entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 1, NULL),
(25847, 17, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25848, 9, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25849, 21, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25850, 11, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25851, 22, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25852, 19, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 0, NULL),
(25853, 12, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 1, NULL),
(25854, 13, 'Monique entrou na partida.', '2025-04-27 18:24:13', 0, 'join', 1, NULL),
(25855, 17, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 0, NULL),
(25856, 9, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 0, NULL),
(25857, 21, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 0, NULL),
(25858, 11, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 0, NULL),
(25859, 22, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 0, NULL),
(25860, 19, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 0, NULL),
(25861, 10, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 1, NULL),
(25862, 13, 'Roberto entrou na partida.', '2025-04-27 18:24:14', 0, 'join', 1, NULL),
(25863, 10, 'Windsor iniciou um leilão para Av Higienopolis! Confirme sua participação.', '2025-04-27 18:29:49', 0, 'leilao', 1, 511),
(25864, 12, 'Windsor iniciou um leilão para Av Higienopolis! Confirme sua participação.', '2025-04-27 18:29:49', 0, 'leilao', 1, 511),
(25865, 10, 'Windsor iniciou um leilão para Av Higienopolis! Confirme sua participação.', '2025-04-27 18:37:35', 0, 'leilao', 0, 512),
(25866, 12, 'Windsor iniciou um leilão para Av Higienopolis! Confirme sua participação.', '2025-04-27 18:37:35', 0, 'leilao', 0, 512),
(25867, 10, 'Windsor iniciou um leilão para Av Niemeyer! Confirme sua participação.', '2025-04-27 18:41:18', 0, 'leilao', 0, 513),
(25868, 12, 'Windsor iniciou um leilão para Av Niemeyer! Confirme sua participação.', '2025-04-27 18:41:18', 0, 'leilao', 0, 513);

-- --------------------------------------------------------

--
-- Estrutura para tabela `notifications_viewed`
--

CREATE TABLE `notifications_viewed` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `notifications_viewed`
--

INSERT INTO `notifications_viewed` (`notification_id`, `user_id`, `viewed_at`) VALUES
(25845, 10, '2025-04-27 18:24:13'),
(25846, 12, '2025-04-27 18:24:14'),
(25853, 12, '2025-04-27 18:24:14'),
(25854, 13, '2025-04-27 18:24:16'),
(25861, 10, '2025-04-27 18:24:16'),
(25862, 13, '2025-04-27 18:24:16'),
(25863, 10, '2025-04-27 18:29:49'),
(25864, 12, '2025-04-27 18:29:49');

-- --------------------------------------------------------

--
-- Estrutura para tabela `objetivos`
--

CREATE TABLE `objetivos` (
  `id` int(11) NOT NULL,
  `nome_objetivo` varchar(255) DEFAULT NULL,
  `descricao_objetivo` text DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `objetivo1` varchar(255) DEFAULT NULL,
  `objetivo2` varchar(255) DEFAULT NULL,
  `objetivo3` varchar(255) DEFAULT NULL,
  `objetivo4` varchar(255) DEFAULT NULL,
  `assigned` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `objetivos`
--

INSERT INTO `objetivos` (`id`, `nome_objetivo`, `descricao_objetivo`, `status`, `objetivo1`, `objetivo2`, `objetivo3`, `objetivo4`, `assigned`) VALUES
(1, 'Magnata das Conexões', 'Adquirir ação da Viação Garcia e construir pelo menos 6 casas em propriedades próximas a ação.', 0, 'Ação da <b><font color=\"#003f7c\">Viação Garcia</font></b>', '6 Casas', '', NULL, 1),
(2, 'Mestre da Comunicação', 'Controlar as ações da Mastercard e Globo, construir pelo menos 6 casas em propriedades no conjunto roxo.', 0, 'Ações <b><font color=\'Red\'>Master</font><font color=\"orange\">card</font></b> e <b><font color=\"#E60012\">G</font><font color=\"#EA4C89\">l</font><font color=\"#FAA61A\">o</font><font color=\"#8BC34A\">b</font><font color=\"#03A9F4\">o</font></b>', '6 <font color=\"purple\"><b>Casas</b></font>', '', NULL, 0),
(3, 'Urbanista', 'Adquirir um conjunto completo de propriedades de qualquer cor e construir 1 hotel e pelo menos 4 casas nesse conjunto.', 0, '1 Conj.', '1 Hotel', '4 Casas', NULL, 1),
(4, 'Comerciante Estratégico', 'Adquirir todos os conjuntos de propriedades de cores laranja ou amarelo, construir 6 casas e investir em ações da Petrobras.', 0, 'Conj. <font color=\"orange\"><b>Lar.</b></font> ou <font color=\"gold\"><b>Ama.</b></font>', 'Ação <b><font color=\"green\">Petrobras</font></b>', '6 Casas', NULL, 1),
(5, 'Colecionador Versátil', 'Possuir um conjunto completo de propriedades de qualquer cor e construir 5 casas nessas propriedades. Adquirir ações de pelo menos três tipos diferentes.', 0, '1 Conj.', '5 Casas', '3 Ações', NULL, 0),
(6, 'Estrategista de Elite', 'Adquirir todas as propriedades do conjunto verde escuro ou azul, construir 6 casas nessas propriedades e adquirir ações da GOL e Mercado Livre.', 0, 'Conj. <font color=\"#006400\"><b>Verde Esc.</b></font> ou <font color=\"blue\"><b>Azul</b></font>', '6 Casas', 'Ação <font color=\"orage\">G</font><font color=\"gray\">O</font><font color=\"oragen\">L</font> e <font color=\"gold\">Mercado Livre</font>', NULL, 0);

-- --------------------------------------------------------

--
-- Estrutura para tabela `salas`
--

CREATE TABLE `salas` (
  `id` int(11) NOT NULL,
  `codigo_sala` varchar(10) NOT NULL,
  `data_criacao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `salas`
--

INSERT INTO `salas` (`id`, `codigo_sala`, `data_criacao`) VALUES
(1, 'XB0J1Y', '2024-09-13 04:44:04'),
(2, '452YDN', '2024-09-13 04:44:07'),
(3, '3KG86Z', '2024-09-13 04:45:40'),
(4, 'MJDY8H', '2024-09-13 04:48:32'),
(5, 'RWPA0I', '2024-09-13 04:49:53'),
(6, 'V3INB8', '2024-09-13 04:51:10');

-- --------------------------------------------------------

--
-- Estrutura para tabela `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nickname` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `balance` decimal(15,2) DEFAULT 15000000.00,
  `abandonou` tinyint(1) DEFAULT 0,
  `notificado` tinyint(1) DEFAULT 0,
  `last_reward_time` timestamp NULL DEFAULT NULL,
  `icone` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `users`
--

INSERT INTO `users` (`id`, `nickname`, `password`, `balance`, `abandonou`, `notificado`, `last_reward_time`, `icone`) VALUES
(9, 'Carol', '$2y$10$vROwhNL/K1aESifSKIpwVuzrRL198sXICG4lJAbWCbwbcp0fY7Gfe', 15000000.00, 0, 0, NULL, NULL),
(10, 'Monique', '$2y$10$8tojQsmGcXazi4ptPAzxXeZdivcaylHFPITdwyp.aNP6TlREPfymS', 15000000.00, 0, 0, NULL, 'fa-cash-register'),
(11, 'Jhow', '$2y$10$GlCUEgb6MkHihHTI2/fPmO62s5.MNiIMLypYnu1b4rZqovpPowqZ2', 15000000.00, 0, 0, NULL, NULL),
(12, 'Roberto', '$2y$10$4TMbH0L5n4IABAjUQo7v5.VsEr9VLdKfjaczK6ltxfybCXKe1z7um', 15000000.00, 0, 0, NULL, 'fa-database'),
(13, 'Windsor', '$2y$10$XIYfCtsW134JoR8qxpaITeQl.jPduz//48Jvb0.kJVOVuzDZalF/i', 15000000.00, 0, 0, NULL, 'fa-piggy-bank'),
(17, 'Amanda', '$2y$10$r6ObXk884gsO9T6DossRVeA7haVm1pUXFtz2DRgjbF249P/rQaRVe', 15000000.00, 0, 0, NULL, NULL),
(19, 'Luka', '$2y$10$8h1aGuA8Ey/CtfstRlZ5auMWkK8pOMJttDjnGytVKWMIQFPbNNc9C', 15000000.00, 0, 0, NULL, NULL),
(21, 'Dudu', '$2y$10$3GF5C2W8P14SVTu91OhtBOHMLU4AjxJTLJUknz9g7JNPlZMb5foky', 15000000.00, 0, 0, NULL, NULL),
(22, 'Lokes', '$2y$10$mKOHKWFhK1R6X4Q6PlRDueklXtSlgsanSIR7JAlJmmzpLM8oDZHKi', 15000000.00, 0, 0, NULL, NULL);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `conjunto`
--
ALTER TABLE `conjunto`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `game_state`
--
ALTER TABLE `game_state`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `game_status`
--
ALTER TABLE `game_status`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `game_timer`
--
ALTER TABLE `game_timer`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `jogadores`
--
ALTER TABLE `jogadores`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sala_id` (`sala_id`);

--
-- Índices de tabela `jogando`
--
ALTER TABLE `jogando`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `lances`
--
ALTER TABLE `lances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leilao_id` (`leilao_id`),
  ADD KEY `jogador_id` (`jogador_id`);

--
-- Índices de tabela `lance_turnos`
--
ALTER TABLE `lance_turnos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leilao_id` (`leilao_id`),
  ADD KEY `jogador_id` (`jogador_id`);

--
-- Índices de tabela `leilao_participantes`
--
ALTER TABLE `leilao_participantes`
  ADD PRIMARY KEY (`leilao_id`,`jogador_id`);

--
-- Índices de tabela `leiloes`
--
ALTER TABLE `leiloes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jogador_lance_id` (`jogador_lance_id`),
  ADD KEY `leiloes_ibfk_3` (`criador_id`);

--
-- Índices de tabela `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `notifications_viewed`
--
ALTER TABLE `notifications_viewed`
  ADD PRIMARY KEY (`notification_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Índices de tabela `objetivos`
--
ALTER TABLE `objetivos`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `salas`
--
ALTER TABLE `salas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_sala` (`codigo_sala`);

--
-- Índices de tabela `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Índices de tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nickname` (`nickname`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `conjunto`
--
ALTER TABLE `conjunto`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `game_state`
--
ALTER TABLE `game_state`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `game_status`
--
ALTER TABLE `game_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `game_timer`
--
ALTER TABLE `game_timer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `jogadores`
--
ALTER TABLE `jogadores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `jogando`
--
ALTER TABLE `jogando`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=734;

--
-- AUTO_INCREMENT de tabela `lances`
--
ALTER TABLE `lances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=170;

--
-- AUTO_INCREMENT de tabela `lance_turnos`
--
ALTER TABLE `lance_turnos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT de tabela `leiloes`
--
ALTER TABLE `leiloes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=514;

--
-- AUTO_INCREMENT de tabela `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25869;

--
-- AUTO_INCREMENT de tabela `salas`
--
ALTER TABLE `salas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3716;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `jogadores`
--
ALTER TABLE `jogadores`
  ADD CONSTRAINT `jogadores_ibfk_1` FOREIGN KEY (`sala_id`) REFERENCES `salas` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `lances`
--
ALTER TABLE `lances`
  ADD CONSTRAINT `lances_ibfk_1` FOREIGN KEY (`leilao_id`) REFERENCES `leiloes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lances_ibfk_2` FOREIGN KEY (`jogador_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `lance_turnos`
--
ALTER TABLE `lance_turnos`
  ADD CONSTRAINT `lance_turnos_ibfk_1` FOREIGN KEY (`leilao_id`) REFERENCES `leiloes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lance_turnos_ibfk_2` FOREIGN KEY (`jogador_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `leiloes`
--
ALTER TABLE `leiloes`
  ADD CONSTRAINT `leiloes_ibfk_2` FOREIGN KEY (`jogador_lance_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `leiloes_ibfk_3` FOREIGN KEY (`criador_id`) REFERENCES `users` (`id`);

--
-- Restrições para tabelas `notifications_viewed`
--
ALTER TABLE `notifications_viewed`
  ADD CONSTRAINT `notifications_viewed_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`),
  ADD CONSTRAINT `notifications_viewed_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Restrições para tabelas `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
