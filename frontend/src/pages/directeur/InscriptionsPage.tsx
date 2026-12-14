import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/Input';
import { Select } from '../../components/ui/Select';
import { Modal } from '../../components/ui/Modal';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { Table, Column } from '../../components/ui/Table';
import { formatDate } from '../../utils/formatters';
import { UserCheck, ArrowRightLeft, Users, XCircle, Plus } from 'lucide-react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import * as z from 'zod';

const inscriptionSchema = z.object({
  eleve_id: z.union([z.string(), z.number()]).refine((val) => Number(val) > 0, {
    message: 'Veuillez sélectionner un élève.',
  }),
  classe_id: z.union([z.string(), z.number()]).refine((val) => Number(val) > 0, {
    message: 'Veuillez choisir une classe.',
  }),
  type: z.enum(['nouvelle', 'reinscription', 'redoublement', 'transfert']),
  date_inscription: z.string().optional(),
});

type InscriptionFormData = z.infer<typeof inscriptionSchema>;

export const InscriptionsPage: React.FC = () => {
  const [isModalInscriptionOpen, setIsModalInscriptionOpen] = useState(false);
  const [isModalChangementOpen, setIsModalChangementOpen] = useState(false);
  const [isModalMasseOpen, setIsModalMasseOpen] = useState(false);

  const [selectedInscription, setSelectedInscription] = useState<any | null>(null);
  const [nouvelleClasseId, setNouvelleClasseId] = useState<number | ''>('');
  const [classeSourceId, setClasseSourceId] = useState<number | ''>('');
  const [classeCibleId, setClasseCibleId] = useState<number | ''>('');

  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  // Données classes
  const { data: classesData } = useQuery({
    queryKey: ['classes'],
    queryFn: () => directeurService.getClasses(),
  });

  // Données élèves
  const { data: elevesData } = useQuery({
    queryKey: ['eleves-all'],
    queryFn: () => directeurService.getEleves({ page: 1, per_page: 100 }),
  });

  const classesList = classesData || [];
  const elevesList = elevesData?.data || [];

  const { register, handleSubmit, reset, formState: { errors, isSubmitting } } = useForm<InscriptionFormData>({
    resolver: zodResolver(inscriptionSchema),
    defaultValues: {
      type: 'nouvelle',
      date_inscription: new Date().toISOString().split('T')[0],
    },
  });

  const [formEleveId, setFormEleveId] = useState<string>('');
  const [formClasseId, setFormClasseId] = useState<string>('');
  const [formType, setFormType] = useState<string>('nouvelle');
  const [formDate, setFormDate] = useState<string>(new Date().toISOString().split('T')[0]);

  const handleManualSubmitInscription = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formEleveId || !formClasseId) {
      toastError('Veuillez sélectionner un élève et une classe.');
      return;
    }
    try {
      await directeurService.inscrireEleve({
        eleve_id: Number(formEleveId),
        classe_id: Number(formClasseId),
        type: formType,
        date_inscription: formDate,
      });
      success('Inscription enregistrée avec succès.');
      setIsModalInscriptionOpen(false);
      setFormEleveId('');
      setFormClasseId('');
      queryClient.invalidateQueries({ queryKey: ['eleves-all'] });
      queryClient.invalidateQueries({ queryKey: ['eleves'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'inscription.');
    }
  };

  const handleChangerClasse = async () => {
    if (!selectedInscription || !nouvelleClasseId) return;
    try {
      await directeurService.changerClasse(selectedInscription.id, Number(nouvelleClasseId));
      success('Changement de classe effectué avec succès.');
      setIsModalChangementOpen(false);
      setSelectedInscription(null);
      setNouvelleClasseId('');
      queryClient.invalidateQueries({ queryKey: ['eleves-all'] });
      queryClient.invalidateQueries({ queryKey: ['eleves'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors du changement de classe.');
    }
  };

  const handleAnnulerInscription = async (inscriptionId: number) => {
    if (!window.confirm('Êtes-vous sûr de vouloir annuler cette inscription ?')) return;
    try {
      await directeurService.annulerInscription(inscriptionId, 'Annulation administrative');
      success('Inscription annulée.');
      queryClient.invalidateQueries({ queryKey: ['eleves-all'] });
      queryClient.invalidateQueries({ queryKey: ['eleves'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'annulation.');
    }
  };

  const handleReinscriptionMasse = async () => {
    if (!classeSourceId || !classeCibleId) {
      toastError('Veuillez renseigner la classe source et la classe cible.');
      return;
    }
    try {
      const classeCibleObj = classesList.find((c: any) => String(c.id) === String(classeCibleId));
      const anneeCibleId = classeCibleObj?.annee_scolaire_id ?? classesList[0]?.annee_scolaire_id ?? 1;
      const res = await directeurService.reinscriptionEnMasse({
        classe_source_id: Number(classeSourceId),
        classe_cible_id: Number(classeCibleId),
        annee_scolaire_cible_id: Number(anneeCibleId),
      });
      success(`Réinscription en masse terminée : ${res.inscrits || 0} élève(s) réinscrit(s).`);
      setIsModalMasseOpen(false);
      queryClient.invalidateQueries({ queryKey: ['eleves-all'] });
      queryClient.invalidateQueries({ queryKey: ['eleves'] });
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la réinscription en masse.');
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Gestion des Inscriptions</h2>
          <p className="text-xs text-slate-500 mt-1">
            Inscriptions individuelles, réinscriptions en masse, mutations de classe et annulations.
          </p>
        </div>
        <div className="flex items-center gap-2">
          <Button variant="outline" size="sm" onClick={() => setIsModalMasseOpen(true)}>
            <Users className="w-3.5 h-3.5" />
            Réinscription en Masse
          </Button>
          <Button variant="primary" size="sm" onClick={() => setIsModalInscriptionOpen(true)}>
            <Plus className="w-3.5 h-3.5" />
            Nouvelle Inscription
          </Button>
        </div>
      </div>

      {/* Cartes d'opérations courantes */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        <Card title="Inscriptions Actives">
          <p className="text-xs text-slate-600">
            Assurez-vous que chaque élève actif dispose d'un matricule généré et d'une affectation de classe pour l'année en cours.
          </p>
        </Card>

        <Card title="Passage de classe">
          <p className="text-xs text-slate-600">
            Utilisez l'assistant de réinscription en masse pour basculer automatiquement une classe entière vers le niveau supérieur.
          </p>
        </Card>

        <Card title="Règles d'intégrité">
          <p className="text-xs text-slate-600">
            Un élève ne peut pas être inscrit deux fois sur la même année scolaire avec le statut actif.
          </p>
        </Card>
      </div>

      {/* Liste des dernières inscriptions */}
      <Card title="Élèves inscrits (Dernières saisies)">
        <div className="space-y-3">
          {elevesList.filter((e: any) => e.inscription_courante).map((e: any) => (
            <div key={e.id} className="p-3 bg-white border border-slate-200 rounded-xl flex items-center justify-between text-xs">
              <div className="flex items-center gap-3">
                <span className="font-mono font-bold text-slate-800">{e.matricule}</span>
                <span className="font-medium text-slate-900">{e.nom} {e.prenoms}</span>
                <Badge variant="info">{e.inscription_courante?.classe?.libelle || 'Classe'}</Badge>
              </div>

              <div className="flex items-center gap-2">
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => {
                    setSelectedInscription(e.inscription_courante);
                    setIsModalChangementOpen(true);
                  }}
                >
                  <ArrowRightLeft className="w-3.5 h-3.5" />
                  Changer Classe
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  className="text-red-600 hover:bg-red-50"
                  onClick={() => handleAnnulerInscription(e.inscription_courante.id)}
                >
                  <XCircle className="w-3.5 h-3.5" />
                  Annuler
                </Button>
              </div>
            </div>
          ))}
        </div>
      </Card>

      {/* Modal Inscription Individuelle */}
      <Modal
        isOpen={isModalInscriptionOpen}
        onClose={() => setIsModalInscriptionOpen(false)}
        title="Inscrire un élève"
        description="Affectez l'élève à une classe de l'année scolaire en cours."
      >
        <form data-testid="form-inscription" onSubmit={handleManualSubmitInscription} className="space-y-4">
          <div>
            <label htmlFor="eleve_id_select" className="block text-xs font-semibold text-slate-700 mb-1">Élève</label>
            <select
              id="eleve_id_select"
              value={formEleveId}
              onChange={(e) => setFormEleveId(e.target.value)}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner un élève...</option>
              {elevesList.map((e: any) => (
                <option key={e.id} value={e.id}>
                  {e.nom} {e.prenoms} ({e.matricule || 'Nouveau'})
                </option>
              ))}
            </select>
          </div>

          <div>
            <label htmlFor="classe_id_select" className="block text-xs font-semibold text-slate-700 mb-1">Classe Cible</label>
            <select
              id="classe_id_select"
              value={formClasseId}
              onChange={(e) => setFormClasseId(e.target.value)}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner une classe...</option>
              {classesList.map((c: any) => (
                <option key={c.id} value={c.id}>{c.libelle}</option>
              ))}
            </select>
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Type d'inscription</label>
              <select
                value={formType}
                onChange={(e) => setFormType(e.target.value)}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              >
                <option value="nouvelle">Nouvelle</option>
                <option value="reinscription">Réinscription</option>
                <option value="redoublement">Redoublement</option>
                <option value="transfert">Transfert</option>
              </select>
            </div>
            <Input
              label="Date d'inscription"
              type="date"
              value={formDate}
              onChange={(e) => setFormDate(e.target.value)}
            />
          </div>

          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button variant="outline" type="button" onClick={() => setIsModalInscriptionOpen(false)}>Annuler</Button>
            <Button variant="primary" type="submit">Confirmer l'inscription</Button>
          </div>
        </form>
      </Modal>

      {/* Modal Changement de Classe */}
      <Modal
        isOpen={isModalChangementOpen}
        onClose={() => setIsModalChangementOpen(false)}
        title="Changer de classe"
        description="Transférer l'inscription vers une autre classe de l'année."
      >
        <div className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Nouvelle Classe</label>
            <select
              value={nouvelleClasseId}
              onChange={(e) => setNouvelleClasseId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Choisir la nouvelle classe...</option>
              {classesList.map((c: any) => (
                <option key={c.id} value={c.id}>{c.libelle}</option>
              ))}
            </select>
          </div>

          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button variant="outline" onClick={() => setIsModalChangementOpen(false)}>Annuler</Button>
            <Button variant="primary" disabled={!nouvelleClasseId} onClick={handleChangerClasse}>
              Valider la mutation
            </Button>
          </div>
        </div>
      </Modal>

      {/* Modal Réinscription en Masse */}
      <Modal
        isOpen={isModalMasseOpen}
        onClose={() => setIsModalMasseOpen(false)}
        title="Réinscription en Masse"
        description="Réinscrire tous les élèves d'une classe source vers une classe supérieure."
      >
        <div className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Classe Source (Départ)</label>
            <select
              value={classeSourceId}
              onChange={(e) => setClasseSourceId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner la classe source...</option>
              {classesList.map((c: any) => (
                <option key={c.id} value={c.id}>{c.libelle}</option>
              ))}
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-slate-700 mb-1">Classe Cible (Arrivée)</label>
            <select
              value={classeCibleId}
              onChange={(e) => setClasseCibleId(Number(e.target.value) || '')}
              className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="">Sélectionner la classe cible...</option>
              {classesList.map((c: any) => (
                <option key={c.id} value={c.id}>{c.libelle}</option>
              ))}
            </select>
          </div>

          <div className="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <Button variant="outline" onClick={() => setIsModalMasseOpen(false)}>Annuler</Button>
            <Button variant="primary" disabled={!classeSourceId || !classeCibleId} onClick={handleReinscriptionMasse}>
              Lancer la réinscription
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
};
