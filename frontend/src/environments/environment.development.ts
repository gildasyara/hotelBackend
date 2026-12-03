export const environment = {
  production: false,
  // Meme adresse que l'application : "ng serve" transmet /api au backend Laravel
  // (voir proxy.conf.json -> http://127.0.0.1:8000). Pas de CORS ni de souci localhost/IPv6.
  apiUrl: '/api',
};
