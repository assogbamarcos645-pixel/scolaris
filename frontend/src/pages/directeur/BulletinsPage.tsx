import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { directeurService } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { useToast } from '../../components/ui/Toast';
import { Spinner } from '../../components/ui/Spinner';
import { FileText, Download, Send, CheckCircle2, Play, Users } from 'lucide-react';

export const BulletinsPage: React.FC = () => {
  const [selectedClasseId, setSelectedClasseId] = useState<number | ''>('');
  const [periodeId, setPeriodeId] = useState<number | ''>('');
  const [isProcessing, setIsProcessing] = useState(false);

  const { success, error: toastError } = useToast();

  const { data: classesData } = useQuery({
    queryKey: ['classes'],
    queryFn: () => directeurService.getClasses(),
  });

  const { data: periodesData } = useQuery({
    queryKey: ['periodes-annee-courante'],
    queryFn: () => directeurService.getPeriodesAnneeCourante(),
  });

  const classes = classesData || [];
  const periodes = periodesData || [];
  const activePeriodeId = periodeId || (periodes[0]?.id ?? '');

  const handleGenererBulletins = async () => {
    if (!selectedClasseId || !activePeriodeId) {
      toastError('Veuillez sélectionner une période et une classe.');
      return;
    }
    setIsProcessing(true);
    try {
      await directeurService.genererBulletinsClasse(Number(selectedClasseId), Number(activePeriodeId));
      success('Génération des bulletins terminée avec succès.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la génération des bulletins.');
    } finally {
      setIsProcessing(false);
    }
  };

  const handlePublierBulletins = async () => {
    if (!selectedClasseId || !activePeriodeId) {
      toastError('Veuillez sélectionner une période et une classe.');
      return;
    }
    if (!window.confirm('Confirmer la publication des bulletins ? Les parents recevront les notifications.')) {
      return;
    }
    setIsProcessing(true);
    try {
      await directeurService.publierBulletinsClasse(Number(selectedClasseId), Number(activePeriodeId));
      success('Bulletins publiés avec succès et notifications transmises aux parents.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de la publication.');
    } finally {
      setIsProcessing(false);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h2 className="text-xl font-bold text-slate-900 tracking-tight">Gestion des Bulletins Scolaires</h2>
        <p className="text-xs text-slate-500 mt-1">
          Calcul des moyennes semestrielles/trimestrielles, snapshots figés, publication et distribution.
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
        <Card title="Étape 1 : Période & Classe">
          <div className="space-y-3">
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Période d'évaluation</label>
              <select
                value={activePeriodeId}
                onChange={(e) => setPeriodeId(Number(e.target.value) || '')}
                className="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
              >
                {periodes.length === 0 && <option value="">Aucune période disponible</option>}
                {periodes.map((p: any) => (
                  <option key={p.id} value={p.id}>
                    {p.libelle}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Classe ciblée</label>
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
          </div>
        </Card>

        <Card title="Étape 2 : Génération en Masse">
          <div className="space-y-3">
            <p className="text-xs text-slate-600">
              Calcule les moyennes pondérées, rangs et mentions pour tous les élèves de la classe à partir des évaluations validées.
            </p>
            <Button
              variant="outline"
              size="sm"
              className="w-full"
              disabled={!selectedClasseId || isProcessing}
              onClick={handleGenererBulletins}
            >
              <Play className="w-3.5 h-3.5" />
              Calculer & Générer les Bulletins
            </Button>
          </div>
        </Card>

        <Card title="Étape 3 : Publication">
          <div className="space-y-3">
            <p className="text-xs text-slate-600">
              Fige définitivement les données (snapshot anti-altération), rend les bulletins téléchargeables par les parents et notifie par in-app / SMS.
            </p>
            <Button
              variant="primary"
              size="sm"
              className="w-full"
              disabled={!selectedClasseId || isProcessing}
              onClick={handlePublierBulletins}
            >
              <Send className="w-3.5 h-3.5" />
              Publier les Bulletins
            </Button>
          </div>
        </Card>
      </div>

      <Card title="Consignes & Règles Officielles">
        <ul className="text-xs text-slate-600 space-y-2 list-disc list-inside">
          <li>Seules les évaluations de statut <strong className="text-slate-800">publiée</strong> et de types interrogation / devoir sont comptabilisées.</li>
          <li>Les épreuves d'examens blancs demeurent isolées et ne sont jamais intégrées dans les bulletins officiels.</li>
          <li>Un bulletin publié génère un snapshot JSON scellé garantissant l'intégrité juridique des notes imprimées.</li>
        </ul>
      </Card>
    </div>
  );
};
