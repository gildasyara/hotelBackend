import { DatePipe, DecimalPipe } from '@angular/common';
import { HttpErrorResponse, HttpStatusCode } from '@angular/common/http';
import { Component, ElementRef, computed, inject, signal, viewChild } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatRadioModule } from '@angular/material/radio';
import { MatSelectModule } from '@angular/material/select';

import { Formule, PageAbonnement, ReponsePaiementEnLigne } from '../../../core/models/abonnement';
import { ModePaiement } from '../../../core/models/enums';
import { ErreurApi } from '../../../core/models/session';
import { ajouterJours, aujourdHui } from '../../../shared/dates/dates';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { AbonnementService } from '../abonnement.service';

const DUREES_MOIS = [1, 3, 6, 12];

/** Numéro du Burkina : 8 chiffres, éventuellement avec +226 / 00226, des espaces ou des points. */
const MOTIF_NUMERO = /^\s*(?:(?:\+|00)226)?[\s.-]*(?:\d[\s.-]*){8}$/;

/**
 * Paiement en ligne de l'abonnement par le gérant : formule, durée, opérateur (ceux que propose le
 * serveur : Orange Money aujourd'hui), puis numéro et code de paiement (OTP) généré sur le téléphone.
 * Le montant affiché est indicatif : le serveur le recalcule.
 * Se ferme en renvoyant la réponse du serveur si le paiement est accepté.
 */
@Component({
  selector: 'app-paiement-en-ligne',
  imports: [
    DatePipe,
    DecimalPipe,
    ReactiveFormsModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatRadioModule,
    MatSelectModule,
  ],
  templateUrl: './paiement-en-ligne.html',
  styleUrl: './paiement-en-ligne.scss',
})
export class PaiementEnLigne {
  private readonly abonnementService = inject(AbonnementService);
  private readonly fenetre = inject(MatDialogRef<PaiementEnLigne, ReponsePaiementEnLigne>);

  protected readonly page = inject<PageAbonnement>(MAT_DIALOG_DATA);
  protected readonly informations = this.page.paiementEnLigne;
  protected readonly durees = DUREES_MOIS;
  protected readonly messageErreur = messageErreur;

  protected readonly formulaire = inject(NonNullableFormBuilder).group({
    idFormule: [this.formuleProposee(), Validators.required],
    nombreMois: [1, Validators.required],
    // Premier opérateur proposé par le serveur (Orange Money aujourd'hui).
    operateur: [this.page.paiementEnLigne.operateurs[0]?.valeur ?? ModePaiement.ORANGE_MONEY, Validators.required],
    numeroTelephone: ['', [Validators.required, Validators.pattern(MOTIF_NUMERO)]],
    codeOtp: ['', [Validators.required, Validators.pattern(/^\s*\d{4,8}\s*$/)]],
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  private readonly contenu = viewChild.required('contenu', { read: ElementRef });

  private readonly valeurs = toSignal(this.formulaire.valueChanges, { initialValue: this.formulaire.getRawValue() });

  protected readonly montant = computed(() => {
    const formule = this.page.formules.find((f) => f.idFormule === this.valeurs().idFormule);
    return Math.round((formule?.prixMensuel ?? 0) * (this.valeurs().nombreMois ?? 1));
  });

  /** Instruction de l'opérateur choisi, avec le montant exact à composer. */
  protected readonly instruction = computed(() => {
    const operateur = this.informations.operateurs.find((o) => o.valeur === this.valeurs().operateur);
    return (operateur?.instruction ?? '').replaceAll('{montant}', String(this.montant()));
  });

  /** Même règle que le serveur : le lendemain de la fin des droits, ou aujourd'hui s'ils sont terminés. */
  private readonly finDesDroits = this.page.situation.dateFin;
  protected readonly debut = computed(() =>
    this.finDesDroits && this.finDesDroits >= aujourdHui() ? ajouterJours(this.finDesDroits, 1) : aujourdHui(),
  );

  /** Formule dont les limites sont en dessous de ce que l'hôtel utilise déjà. */
  protected tropPetite(formule: Formule): boolean {
    const { chambres, utilisateurs } = this.page.utilisation;
    return (
      (formule.nombreChambresMax !== null && chambres > formule.nombreChambresMax) ||
      utilisateurs > formule.nombreUtilisateursMax
    );
  }

  protected payer(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    this.abonnementService.payerEnLigne(this.formulaire.getRawValue()).subscribe({
      next: (reponse) => this.fenetre.close(reponse),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        // Le motif du refus s'affiche en haut de la fenêtre, bien visible même sur un petit écran :
        // erreur générale, code refusé par l'opérateur, paiement déjà en cours, opérateur sans réponse.
        const general = appliquerErreursServeur(this.formulaire, erreur);
        const codeRefuse = this.formulaire.controls.codeOtp.getError('serveur') as string | undefined;
        const autre =
          erreur instanceof HttpErrorResponse && erreur.status !== HttpStatusCode.UnprocessableEntity
            ? (erreur.error as ErreurApi | null)?.message
            : undefined;
        this.messageGeneral.set(general ?? codeRefuse ?? autre ?? null);
        this.contenu().nativeElement.scrollTop = 0;
      },
    });
  }

  /** La formule en vigueur si elle convient encore, sinon la première qui convient. */
  private formuleProposee(): number {
    const courante = this.page.formules.find((f) => f.idFormule === this.page.situation.formule.idFormule);
    const formule = courante && !this.tropPetite(courante) ? courante : this.page.formules.find((f) => !this.tropPetite(f));
    return (formule ?? this.page.situation.formule).idFormule;
  }
}
