<?php

declare(strict_types=1);

// MCP servers are registered here (design 19.1): one web server per app behind the token pipeline of 19.6, and the
// read-only stdio server of 9B.11. Registered with 10B.3 / 11B.3; nothing in this file may reach approve or execute.
