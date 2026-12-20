import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { Table, Column } from '../../components/ui/Table';
import { PrevisionsTresorerieCard } from '../../components/directeur/PrevisionsTresorerieCard';
import { formatFCFA, formatDate } from '../../utils/formatters';
import {
  CreditCard,
  Plus,
  FileSpreadsheet,
  Download,
  AlertCircle,
  BellRing,
  Wallet,
  Receipt,
  CheckCircle,
} from 'lucide-react';

export const FinancesPage: React.FC = () => {
  const [selectedClasseId, setSelectedClasseId] = useState<number | ''>('');
  const [isPaiementModalOpen, setIsPaiementModalOpen] = useState(false);
  const [isFraisModalOpen, setIsFraisModalOpen] = useState(false);
  const [isRelanceLoading, setIsRelanceLoading] = useState(false);

  // Formulaire de création de frais scolaire
  const [fraisLibelle, setFraisLibelle] = useState('');
  const [fraisType, setFraisType] = useState<'scolarite' | 'inscription' | 'autre'>('scolarite');
  const [fraisMontant, setFraisMontant] = useState<number | ''>(75000);
  const [fraisNiveauId, setFraisNiveauId] = useState<number | ''>('');
  const [isSavingFrais, setIsSavingFrais] = useState(false);

  // Formulaire de paiement
  const [eleveId, setEleveId] = useState<number | ''>('');
  const [fraisId, setFraisId] = useState<number | ''>('');
  const [montant, setMontant] = useState<number | ''>(25000);
  const [mode, setMode] = useState<string>('especes');
  const [reference, setReference] = useState<string>('');

  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const { data: classesData } = useQuery({
    queryKey: ['classes'],
    queryFn: () => directeurService.getClasses(),
  });

  const { data: fraisData } = useQuery({
    queryKey: ['frais-liste'],
    queryFn: () => directeurService.getFrais(),
  });

  const { data: niveauxData } = useQuery({
    queryKey: ['niveaux'],
    queryFn: () => directeurService.getNiveaux(),
  });

  const { data: anneesData } = useQuery({
    queryKey: ['annees-scolaires'],
    queryFn: () => directeurService.getAnneesScolaires(),
  });

  const niveaux = Array.isArray(niveauxData) ? niveauxData : [];
  const annees = Array.isArray(anneesData) ? anneesData : [];
  const anneeCourante = annees.find((a: any) => a.est_courante) || annees[0];

  const { data: elevesData } = useQuery({
    queryKey: ['eleves-all'],
    queryFn: () => directeurService.getEleves({ page: 1, per_page: 100 }),
  });

  const { data: situationClasseData } = useQuery({
    queryKey: ['situation-classe', selectedClasseId],
    queryFn: () => directeurService.getSituationClasse(Number(selectedClasseId)),
    enabled: !!selectedClasseId,
  });

  const { data: impayesData } = useQuery({
    queryKey: ['impayes'],
    queryFn: () => directeurService.getImpayes(),
  });

  const { data: journalCaisseData } = useQuery({
    queryKey: ['journal-caisse'],
    queryFn: () => directeurService.getJournalCaisse(),
  });

  const classes = classesData || [];
  const fraisList = fraisData || [];
  const activeFraisId = fraisId || (fraisList[0]?.id ?? '');
  const eleves = elevesData?.data || [];
  const situationClasse = situationClasseData || null;
  const impayes = impayesData?.eleves || [];
  const journalCaisse = journalCaisseData || null;

  const handleEnregistrerPaiement = async () => {
    if (!eleveId || !activeFraisId || !montant) {
      toastError('Veuillez sélectionner un élève, un frais et indiquer un montant.');
      return;
    }
    try {
      const paiement = await directeurService.enregistrerPaiement({
        eleve_id: Number(eleveId),
        frais_id: Number(activeFraisId),
        montant: Number(montant),
        mode,
        reference: reference || undefined,
        date_paiement: new Date().toISOString().split('T')[0],
      });
      success(`Paiement de ${formatFCFA(montant)} enregistré avec succès.`);
      setIsPaiementModalOpen(false);
      // Télécharger directement le reçu
      if (paiement?.id) {
        await directeurService.telechargerRecuPdf(paiement.id);
      }
      queryClient.invalidateQueries({ queryKey: ['impayes'] });
      queryClient.invalidateQueries({ queryKey: ['journal-caisse'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard-directeur'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'enregistrement du paiement.');
    }
  };

  const handleLancerRelances = async () => {
    setIsRelanceLoading(true);
    try {
      await directeurService.lancerRelancesEnMasse();
      success('Relances de paiement envoyées avec succès par SMS et e-mail.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'envoi des relances.');
    } finally {
      setIsRelanceLoading(false);
    }
  };

  const handleTelechargerJournalPdf = async () => {
    try {
      await directeurService.telechargerJournalCaissePdf();
      success('Journal de caisse PDF téléchargé.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors du téléchargement.');
    }
  };

  const handleCreateFrais = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!fraisLibelle.trim() || !fraisMontant) {
      toastError('Veuillez renseigner le libellé et le montant en FCFA.');
      return;
    }
    setIsSavingFrais(true);
    try {
      await directeurService.createFrais({
        annee_scolaire_id: Number(anneeCourante?.id || 1),
        niveau_id: fraisNiveauId ? Number(fraisNiveauId) : null,
        libelle: fraisLibelle.trim(),
        type: fraisType,
        montant: Number(fraisMontant),
        obligatoire: true,
      });
      success('Frais scolaire configuré avec succès.');
      setIsFraisModalOpen(false);
      setFraisLibelle('');
      setFraisMontant(75000);
      setFraisNiveauId('');
      queryClient.invalidateQueries({ queryKey: ['frais-liste'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la création du frais.');
    } finally {
      setIsSavingFrais(false);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Finances & Recouvrement</h2>
          <p className="text-xs text-slate-500 mt-1">
            Suivi des encaissements en FCFA, reçus numérotés, frais scolaires, relances et journal de caisse.
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button variant="secondary" size="sm" onClick={() => setIsFraisModalOpen(true)}>
            <Plus className="w-3.5 h-3.5" />
            Nouveau Frais
          </Button>
          <Button variant="outline" size="sm" onClick={handleTelechargerJournalPdf}>
            <Download className="w-3.5 h-3.5" />
            Journal de Caisse PDF
          </Button>
          <Button variant="outline" size="sm" onClick={handleLancerRelances} isLoading={isRelanceLoading}>
            <BellRing className="w-3.5 h-3.5 text-amber-600" />
            Lancer les Relances
          </Button>
          <Button variant="primary" size="sm" onClick={() => setIsPaiementModalOpen(true)}>
            <Plus className="w-3.5 h-3.5" />
            Nouveau Paiement
          </Button>
        </div>
      </div>

      {/* Cartes KPI Journal de Caisse */}
      {journalCaisse && (() => {
        const todayStr = new Date().toISOString().split('T')[0];
        const todayEntry = Array.isArray(journalCaisse.jours)
          ? journalCaisse.jours.find((j: any) => j.date === todayStr)
          : null;
        const recettesJour = journalCaisse.total_jour ?? todayEntry?.total ?? 0;
        const cumulPeriode = journalCaisse.total_encaisse ?? journalCaisse.total_general ?? 0;
        const nbAnnulations = journalCaisse.nombre_annulations ?? journalCaisse.nb_annulations ?? 0;

        return (
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <Card>
              <span className="text-xs text-slate-500 font-medium">Recettes du Jour (Valides)</span>
              <p className="text-2xl font-black text-slate-900 mt-1">{formatFCFA(recettesJour)}</p>
            </Card>
            <Card>
              <span className="text-xs text-slate-500 font-medium">Cumul Période</span>
              <p className="text-2xl font-black text-emerald-700 mt-1">{formatFCFA(cumulPeriode)}</p>
            </Card>
            <Card>
              <span className="text-xs text-slate-500 font-medium">Annulations</span>
              <p className="text-2xl font-black text-slate-600 mt-1">{nbAnnulations}</p>
            </Card>
          </div>
        );
      })()}

      {/* Prévisions de trésorerie (30 / 60 / 90 jours) */}
      <PrevisionsTresorerieCard />

      {/* Situation par Classe & Impayés */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div className="lg:col-span-1 space-y-4">
          <Card title="Situation Financière par Classe">
            <div className="space-y-3">
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">Choisir une classe</label>
                <select
                  value={selectedClasseId}
                  onChange={(e) => setSelectedClasseId(Number(e.target.value) || '')}
                  className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
                >
                  <option value="">Sélectionner une classe...</option>
                  {classes.map((c: any) => (
                    <option key={c.id} value={c.id}>{c.libelle}</option>
                  ))}
                </select>
              </div>

              {situationClasse && (
                <div className="pt-3 border-t border-slate-100 space-y-2 text-xs">
                  <div className="flex justify-between">
                    <span className="text-slate-500">Effectif :</span>
                    <span className="font-bold text-slate-800">{situationClasse.effectif} élèves</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-slate-500">Total Attendu :</span>
                    <span className="font-bold text-slate-800">{formatFCFA(situationClasse.total_attendu)}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-slate-500">Total Encaissé :</span>
                    <span className="font-bold text-emerald-700">{formatFCFA(situationClasse.total_encaisse)}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-slate-500">Reste à Recouvrer :</span>
                    <span className="font-bold text-red-600">{formatFCFA(situationClasse.total_solde)}</span>
                  </div>
                  <div className="flex justify-between pt-1">
                    <span className="text-slate-500">Taux Recouvrement :</span>
                    <Badge variant="success">{situationClasse.taux_recouvrement} %</Badge>
                  </div>
                </div>
              )}
            </div>
          </Card>
        </div>

        <div className="lg:col-span-2">
          <Card title="Élèves avec Échéances en Retard (Impayés)">
            <div className="space-y-2">
              {impayes.length === 0 ? (
                <p className="text-xs text-slate-400 py-8 text-center italic">
                  Aucun impayé constaté actuellement.
                </p>
              ) : (
                impayes.slice(0, 10).map((imp: any, idx: number) => {
                  const el = imp.eleve ?? imp;
                  const key = el.id ?? imp.eleve_id ?? idx;
                  return (
                    <div
                      key={key}
                      className="p-3 bg-white border border-slate-200 rounded-xl flex items-center justify-between text-xs"
                    >
                      <div>
                        <span className="font-bold text-slate-900">{el.nom} {el.prenoms}</span>
                        <span className="text-slate-400 block text-[11px]">
                          Matricule : {el.matricule || '—'}
                          {imp.classe?.libelle ? ` · ${imp.classe.libelle}` : ''}
                        </span>
                      </div>

                      <div className="text-right">
                        <span className="font-bold text-red-600 text-sm block">{formatFCFA(imp.montant_retard)}</span>
                        <span className="text-[10px] text-slate-400">en retard</span>
                      </div>
                    </div>
                  );
                })
              )}
            </div>
          </Card>
        </div>
      </div>

      {/* Modal Paiement */}
      <Modal
        isOpen={isPaiementModalOpen}
        onClose={() => setIsPaiementModalOpen(false)}
        title="Enregistrer un Versement"
        description="Génère un reçu officiel avec numérotation séquentielle inviolable."
      >
        <div className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Élève Payeur</label>
            <select
              value={eleveId}
              onChange={(e) => setEleveId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner l'élève...</option>
              {eleves.map((el: any) => (
                <option key={el.id} value={el.id}>
                  {el.nom} {el.prenoms} ({el.matricule})
                </option>
              ))}
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Frais concerné</label>
            <select
              value={activeFraisId}
              onChange={(e) => setFraisId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              {fraisList.length === 0 && <option value="">Aucun frais configuré</option>}
              {fraisList.map((f: any) => (
                <option key={f.id} value={f.id}>
                  {f.libelle} ({formatFCFA(f.montant)})
                </option>
              ))}
            </select>
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Montant (FCFA)</label>
              <input
                type="number"
                value={montant}
                onChange={(e) => setMontant(Number(e.target.value) || '')}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              />
            </div>

            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Mode de Paiement</label>
              <select
                value={mode}
                onChange={(e) => setMode(e.target.value)}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              >
                <option value="especes">Espèces</option>
                <option value="mobile_money">Mobile Money (MTN MoMo / Moov Money / Celtiis)</option>
                <option value="virement">Virement bancaire</option>
                <option value="cheque">Chèque</option>
              </select>
            </div>
          </div>

          <Input
            label="Référence Transaction / Chèque (Optionnel)"
            placeholder="ex: TID-9284712 ou n° chèque"
            value={reference}
            onChange={(e) => setReference(e.target.value)}
          />

          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button variant="outline" onClick={() => setIsPaiementModalOpen(false)}>Annuler</Button>
            <Button variant="primary" onClick={handleEnregistrerPaiement}>
              <Receipt className="w-3.5 h-3.5" />
              Valider & Télécharger Reçu
            </Button>
          </div>
        </div>
      </Modal>
      {/* Modal Nouveau Frais Scolaire */}
      <Modal
        isOpen={isFraisModalOpen}
        onClose={() => setIsFraisModalOpen(false)}
        title="Configurer un Frais Scolaire"
        description="Créez un frais de scolarité, d'inscription ou autre en FCFA entiers."
      >
        <form onSubmit={handleCreateFrais} className="space-y-4">
          <Input
            label="Libellé du frais"
            required
            placeholder="Ex : Scolarité annuelle 2nd cycle, Frais d'inscription..."
            value={fraisLibelle}
            onChange={(e) => setFraisLibelle(e.target.value)}
          />
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Type</label>
              <select
                value={fraisType}
                onChange={(e) => setFraisType(e.target.value as 'scolarite' | 'inscription' | 'autre')}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              >
                <option value="scolarite">Scolarité</option>
                <option value="inscription">Inscription</option>
                <option value="autre">Autre frais</option>
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Montant (FCFA)</label>
              <input
                type="number"
                required
                min={1}
                value={fraisMontant}
                onChange={(e) => setFraisMontant(Number(e.target.value) || '')}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              />
            </div>
          </div>
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Niveau concerné (Optionnel)</label>
            <select
              value={fraisNiveauId}
              onChange={(e) => setFraisNiveauId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Tous les niveaux de l&apos;établissement</option>
              {niveaux.map((n: any) => (
                <option key={n.id} value={n.id}>{n.libelle}</option>
              ))}
            </select>
          </div>
          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button type="button" variant="outline" onClick={() => setIsFraisModalOpen(false)}>Annuler</Button>
            <Button type="submit" variant="primary" isLoading={isSavingFrais}>Enregistrer le frais</Button>
          </div>
        </form>
      </Modal>
    </div>
  );
};
