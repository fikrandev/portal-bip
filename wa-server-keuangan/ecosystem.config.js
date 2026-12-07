module.exports = {
  apps: [
    {
      name: 'wa-server-keuangan',
      script: 'server.js',
      cwd: __dirname,
      instances: 1,
      autorestart: true,
      watch: false,
      max_memory_restart: '500M',
      min_uptime: '10s',
      max_restarts: 50,
      exp_backoff_restart_delay: 2000,
      kill_timeout: 5000,
      time: true,
      env: {
        NODE_ENV: 'production',
        PORT: 8002,
        WA_SERVER_NAME: 'WA Gateway Keuangan BIP'
      }
    }
  ]
};
