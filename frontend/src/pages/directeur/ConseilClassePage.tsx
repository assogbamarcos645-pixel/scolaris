import React, { useState, useEffect } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { directeurService } from '../../services/directeurService';
import { HeroBanner, FuturisticKpiTile } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { Award, CheckCircle2, Save, Send, Users, TrendingUp, FileCheck2 } from 'lucide-react';

interface LigneConseil {
  eleve_id: number;
  matricule: string;
  nom_complet: string;
  sexe: string;
  bulletin_id: number | null;
  statut_bulletin: string;
  moyenne_generale: number | null;
  rang: number | null;
  absences_nj: number;
  faits_count: number;
  mention_suggeree: string;
  decision: string | null;
  appreciation_generale: string;
}

export const ConseilClassePage: React.FC = () => {
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const [classeId, setClasseId] = useState<string>('');
  const [periodeId, setPeriodeId] = useState<string>('');
  const [edits, setEdits] = useState<Record<number, { decision: string; appreciation_generale: string }>>({});
  const [saving, setSaving] = useState(false);

  const { data: classes = [] } = useQuery<any[]>({
    queryKey: ['conseil-classes'],
    queryFn: () => directeurService.getClasses(),
  });

  const { data: periodes = [] } = useQuery<any[]>({
    queryKey: ['conseil-periodes'],
    queryFn: async () => {
      const res = await api.get('/periodes');
      return res.data?.data || res.data || [];
    },
  });

  useEffect(() => {
    if (!classeId && classes.length > 0) setClasseId(String(classes[0].id));
  }, [classes, classeId]);

  useEffect(() => {
    if (!periodeId && periodes.length > 0) setPeriodeId(String(periodes[0].id));
  }, [periodes, periodeId]);

  const { data: conseil, isLoading, refetch } = useQuery({
    queryKey: ['conseil-classe', classeId, periodeId],
    queryFn: async () => {
      const res = await api.get('/conseil-classe', {
        params: { classe_id: Number(classeId), periode_id: Number(periodeId) },
      });
      return res.data?.data;
    },
    enabled: Boolean(classeId && periodeId),
  });

  const eleves: LigneConseil[] = conseil?.eleves || [];

  useEffect(() => {
    if (!eleves.length) return;
    const init: Record<number, { decision: string; appreciation_generale: string }> = {};
    for (const el of eleves) {
      if (el.bulletin_id) {
        init[el.bulletin_id] = {
          decision: el.decision || el.mention_suggeree,
          appreciation_generale: el.appreciation_generale || '',
        };
      }
    }
    setEdits(init);
  }, [conseil]);

  const handleSave = async (publierTout: boolean) => {
    const decisions = Object.entries(edits)
      .filter(([bId]) => {
        const row = eleves.find((e) => e.bulletin_id === Number(bId));
        return row && row.statut_bulletin !== 'publie';
      })
      .map(([bId, val]) => ({
        bulletin_id: Number(bId),
        decision: val.decision,
        appreciation_generale: val.appreciation_generale,
      }));

    if (decisions.length === 0) {
      toastError('Aucun bulletin modifiable à enregistrer (tous publiés ou non générés).');
      return;
    }

    if (publierTout && !window.confirm(`Publier définitivement ${decisions.length} bulletin(s) pour cette classe ?`)) {
      return;
    }

    setSaving(true);
    try {
      const res = await api.post('/conseil-classe/enregistrer', {
        decisions,
        publier_tout: publierTout,
      });
      success(res.data?.message || 'Décisions du conseil enregistrées.');
      queryClient.invalidateQueries({ queryKey: ['conseil-classe'] });
      refetch();
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de l\'enregistrement du conseil de classe.');
    } finally {
      setSaving(false);
    }
  };

  const synthese = conseil?.synthese;

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Mode Conseil de Classe"
        title="Délibérations & Mentions"
        subtitle="Vue synthétique par classe avec proposition automatique de mention, saisie rapide des appréciations et publication en lot."
        actions={
          <>
            <Button
              variant="outline"
              size="sm"
              onClick={() => handleSave(false)}
              isLoading={saving}
              disabled={!eleves.some((e) => e.bulletin_id && e.statut_bulletin !== 'publie')}
            >
              <Save className="w-3.5 h-3.5" />
              Enregistrer les appréciations
            </Button>
            <Button
              size="sm"
              onClick={() => handleSave(true)}
              isLoading={saving}
              disabled={!eleves.some((e) => e.bulletin_id && e.statut_bulletin !== 'publie')}
              className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
            >
              <Send className="w-3.5 h-3.5" />
              Valider &amp; Publier toute la classe
            </Button>
          </>
        }
        footer={
          <div className="flex flex-wrap items-center gap-3">
            <select
              aria-label="Sélectionner une classe"
              value={classeId}
              onChange={(e) => setClasseId(e.target.value)}
              className="h-9 px-3 rounded-lg text-xs font-semibold border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] text-[#181b2e] dark:text-[#eef1fb]"
            >
              {classes.map((c: any) => (
                <option key={c.id} value={c.id}>{c.libelle}</option>
              ))}
            </select>
            <select
              aria-label="Sélectionner une période"
              value={periodeId}
              onChange={(e) => setPeriodeId(e.target.value)}
              className="h-9 px-3 rounded-lg text-xs font-semibold border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] text-[#181b2e] dark:text-[#eef1fb]"
            >
              {periodes.map((p: any) => (
                <option key={p.id} value={p.id}>{p.libelle}</option>
              ))}
            </select>
          </div>
        }
      />

      {synthese && (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <FuturisticKpiTile
            label="Effectif classe"
            value={conseil.classe?.effectif ?? 0}
            icon={<Users className="w-5 h-5" />}
            accent="blue"
            subtext={conseil.classe?.niveau || 'Classe active'}
          />
          <FuturisticKpiTile
            label="Moyenne classe"
            value={synthese.moyenne_classe !== null ? `${synthese.moyenne_classe} / 20` : '—'}
            icon={<Award className="w-5 h-5" />}
            accent="indigo"
            subtext={conseil.periode?.libelle}
          />
          <FuturisticKpiTile
            label="Taux de réussite"
            value={synthese.taux_reussite !== null ? `${synthese.taux_reussite} %` : '—'}
            icon={<TrendingUp className="w-5 h-5" />}
            accent="emerald"
            progress={synthese.taux_reussite ?? 0}
            subtext="Moyenne >= 10 / 20"
          />
          <FuturisticKpiTile
            label="Bulletins publiés"
            value={`${synthese.nb_bulletins_publies} / ${synthese.nb_bulletins_generes}`}
            icon={<FileCheck2 className="w-5 h-5" />}
            accent="gold"
            subtext="Prêts pour parents & élèves"
          />
        </div>
      )}

      {isLoading ? (
        <div className="py-16 flex justify-center">
          <Spinner size="lg" label="Chargement du conseil de classe..." />
        </div>
      ) : eleves.length === 0 ? (
        <EmptyState
          title="Aucun élève inscrit"
          description="Sélectionnez une classe comportant des élèves inscrits pour démarrer le conseil."
        />
      ) : (
        <Card
          title={`Feuille de délibération — ${conseil?.classe?.libelle || ''}`}
          subtitle="Les mentions sont proposées automatiquement selon la moyenne et l'assiduité."
        >
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-[#ece3dd] dark:border-[#252d5c] text-[#5a607a] dark:text-[#9aa3c7]">
                  <th className="py-2.5 pr-3">Rang</th>
                  <th className="py-2.5 pr-3">Élève</th>
                  <th className="py-2.5 pr-3">Moyenne</th>
                  <th className="py-2.5 pr-3">Abs. NJ</th>
                  <th className="py-2.5 pr-3">Décision / Mention</th>
                  <th className="py-2.5 pr-3">Appréciation générale</th>
                  <th className="py-2.5">Statut</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#f2e7e1] dark:divide-[#1e254d]">
                {eleves.map((el) => {
                  const locked = !el.bulletin_id || el.statut_bulletin === 'publie';
                  const current = el.bulletin_id ? edits[el.bulletin_id] : null;
                  return (
                    <tr key={el.eleve_id}>
                      <td className="py-3 pr-3 font-bold text-[#2329A8] dark:text-[#8aa4ff] tabular-nums">
                        {el.rang ? `${el.rang}e` : '—'}
                      </td>
                      <td className="py-3 pr-3">
                        <p className="font-semibold text-[#181b2e] dark:text-white">{el.nom_complet}</p>
                        <p className="text-[10px] text-[#848aa3]">{el.matricule}</p>
                      </td>
                      <td className="py-3 pr-3 font-bold tabular-nums">
                        {el.moyenne_generale !== null ? (
                          <span className={el.moyenne_generale >= 10 ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#FF6624]'}>
                            {el.moyenne_generale.toFixed(2).replace('.', ',')} / 20
                          </span>
                        ) : (
                          '—'
                        )}
                      </td>
                      <td className="py-3 pr-3 tabular-nums">
                        <Badge variant={el.absences_nj > 2 ? 'danger' : 'neutral'} size="sm">
                          {el.absences_nj}
                        </Badge>
                      </td>
                      <td className="py-3 pr-3">
                        {el.bulletin_id ? (
                          <input
                            type="text"
                            disabled={locked}
                            value={current?.decision ?? el.mention_suggeree}
                            onChange={(e) =>
                              setEdits((prev) => ({
                                ...prev,
                                [el.bulletin_id!]: {
                                  decision: e.target.value,
                                  appreciation_generale: prev[el.bulletin_id!]?.appreciation_generale ?? '',
                                },
                              }))
                            }
                            className="w-44 h-8 px-2.5 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] disabled:opacity-60"
                          />
                        ) : (
                          <span className="text-[#848aa3] italic">Générer le bulletin d&apos;abord</span>
                        )}
                      </td>
                      <td className="py-3 pr-3">
                        {el.bulletin_id ? (
                          <input
                            type="text"
                            disabled={locked}
                            placeholder="Appréciation du conseil..."
                            value={current?.appreciation_generale ?? ''}
                            onChange={(e) =>
                              setEdits((prev) => ({
                                ...prev,
                                [el.bulletin_id!]: {
                                  decision: prev[el.bulletin_id!]?.decision ?? el.mention_suggeree,
                                  appreciation_generale: e.target.value,
                                },
                              }))
                            }
                            className="w-56 h-8 px-2.5 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b] disabled:opacity-60"
                          />
                        ) : (
                          '—'
                        )}
                      </td>
                      <td className="py-3">
                        {el.statut_bulletin === 'publie' ? (
                          <Badge variant="success" size="sm">
                            <CheckCircle2 className="w-3 h-3 mr-1" />
                            Publié
                          </Badge>
                        ) : el.statut_bulletin === 'non_genere' ? (
                          <Badge variant="neutral" size="sm">Non généré</Badge>
                        ) : (
                          <Badge variant="warning" size="sm">{el.statut_bulletin}</Badge>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </Card>
      )}
    </div>
  );
};
