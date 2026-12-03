import { registerLocaleData } from '@angular/common';
import localeFr from '@angular/common/locales/fr';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import {
  ApplicationConfig,
  LOCALE_ID,
  inject,
  provideAppInitializer,
  provideBrowserGlobalErrorListeners,
} from '@angular/core';
import { provideRouter, withComponentInputBinding } from '@angular/router';

import { routes } from './app.routes';
import { erreurInterceptor } from './core/interceptors/erreur.interceptor';
import { jetonInterceptor } from './core/interceptors/jeton.interceptor';
import { AuthentificationService } from './core/services/authentification.service';

// Dates, nombres et montants au format français (ex. 15 000 FCFA, 03/12/2026).
registerLocaleData(localeFr);

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideRouter(routes, withComponentInputBinding()),
    // Ordre : le jeton est ajouté, puis les erreurs de la réponse sont traitées.
    provideHttpClient(withInterceptors([jetonInterceptor, erreurInterceptor])),
    { provide: LOCALE_ID, useValue: 'fr' },
    // Avant le premier affichage : recharge l'utilisateur si un jeton est conservé (rafraîchissement de page).
    provideAppInitializer(() => inject(AuthentificationService).restaurerSession()),
  ],
};
