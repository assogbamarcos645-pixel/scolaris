import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '../../lib/api';
import { useAuth } from '../../context/AuthContext';
import { ROLES_ENCADREMENT } from '../../types';
import { directeurService } from '../../services/directeurService';
import { enseignantService } from '../../services/enseignantService';
import { HeroBanner } from '../../components/dashboard/DashboardWidgets';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Modal } from '../../components/ui/Modal';
import { Input } from '../../components/ui/Input';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { ClipboardCheck, Plus, Play, Download } from 'lucide-react';

export const QcmPage: React.FC = () => {
  const { user } = useAuth();
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const isEleve = user?.role === 'eleve';
  const isEncadrement = Boolean(user && ROLES_ENCADREMENT.includes(user.role));
  const canCreate = !isEleve && user?.role !== 'parent';

  const [createOpen, setCreateOpen] = useState(false);
  const [composeQcmId, setComposeQcmId] = useState<number | null>(null);
  const [reponses, setReponses] = useState<Record<string, number>>({});
  const [saving, setSaving] = useState(false);

  const [form, setForm] = useState({
    classe_id: '',
    matiere_id: '',
    titre: '',
    consignes: '',
    duree_minutes: '20',
    bareme: '20',
  });

  const [questions, setQuestions] = useState([
    { enonce: '', opt0: '', opt1: '', opt2: '', bonne: '0', points: '2' },
  ]);

  const { data: qcms = [], isLoading } = useQuery<any[]>({
    queryKey: ['qcms-list'],
    queryFn: async () => (await api.get('/qcms')).data?.data || [],
  });

  const { data: classesList = [] } = useQuery<any[]>({
    queryKey: ['qcm-classes'],
    queryFn: () => directeurService.getClasses(),
    enabled: isEncadrement && createOpen,
  });

  const { data: matieresList = [] } = useQuery<any[]>({
    queryKey: ['qcm-matieres'],
    queryFn: () => directeurService.getMatieres(),
    enabled: isEncadrement && createOpen,
  });

  const { data: mesAff = [] } = useQuery<any[]>({
    queryKey: ['qcm-mes-aff'],
    queryFn: () => enseignantService.getMesAffectations(),
    enabled: user?.role === 'enseignant' && createOpen,
  });

  const { data: composeData } = useQuery({
    queryKey: ['qcm-detail', composeQcmId],
    queryFn: async () => (await api.get(`/qcms/${composeQcmId}`)).data,
    enabled: composeQcmId !== null,
  });

  const classesOptions = isEncadrement
    ? classesList
    : Array.from(new Map(mesAff.filter((a: any) => a.classe).map((a: any) => [a.classe.id, a.classe])).values());
  const matieresOptions = isEncadrement
    ? matieresList
    : Array.from(new Map(mesAff.filter((a: any) => a.matiere).map((a: any) => [a.matiere.id, a.matiere])).values());

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    const formatted = questions
      .filter((q) => q.enonce.trim() && q.opt0.trim() && q.opt1.trim())
      .map((q) => ({
        enonce: q.enonce.trim(),
        options: [q.opt0.trim(), q.opt1.trim(), ...(q.opt2.trim() ? [q.opt2.trim()] : [])],
        bonne_reponse_index: Number(q.bonne),
        points: Number(q.points) || 1,
      }));

    if (!form.classe_id || !form.matiere_id || formatted.length === 0) {
      toastError('Renseignez la classe, la matière et au moins une question complète.');
      return;
    }

    setSaving(true);
    try {
      await api.post('/qcms', {
        classe_id: Number(form.classe_id),
        matiere_id: Number(form.matiere_id),
        titre: form.titre.trim(),
        consignes: form.consignes.trim() || undefined,
        duree_minutes: Number(form.duree_minutes) || 20,
        bareme: Number(form.bareme) || 20,
        questions: formatted,
      });
      success('QCM publié avec succès.');
      setCreateOpen(false);
      setQuestions([{ enonce: '', opt0: '', opt1: '', opt2: '', bonne: '0', points: '2' }]);
      queryClient.invalidateQueries({ queryKey: ['qcms-list'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la publication du QCM.');
    } finally {
      setSaving(false);
    }
  };

  const handleSubmitEleve = async () => {
    if (composeQcmId === null) return;
    setSaving(true);
    try {
      const res = await api.post(`/qcms/${composeQcmId}/soumettre`, { reponses });
      success(res.data?.message || 'QCM corrigé automatiquement.');
      setComposeQcmId(null);
      setReponses({});
      queryClient.invalidateQueries({ queryKey: ['qcms-list'] });
    } catch (err: any) {
      toastError(err?.message || 'Erreur lors de la soumission.');
    } finally {
      setSaving(false);
    }
  };

  const handleImportNotes = async (qcmId: number) => {
    setSaving(true);
    try {
      const res = await api.post(`/qcms/${qcmId}/importer-notes`);
      success(res.data?.message || 'Notes importées dans le carnet.');
      queryClient.invalidateQueries({ queryKey: ['qcms-list'] });
    } catch (err: any) {
      toastError(err?.message || 'Impossible d\'importer les notes.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <HeroBanner
        badge="Évaluations Numériques"
        title="QCM & Devoirs en ligne"
        subtitle="Correction automatique instantanée pour les élèves et import direct des notes dans le carnet d'évaluations."
        actions={
          canCreate ? (
            <Button
              size="sm"
              onClick={() => setCreateOpen(true)}
              className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
            >
              <Plus className="w-4 h-4" />
              Créer un QCM
            </Button>
          ) : undefined
        }
      />

      {isLoading ? (
        <div className="py-16 flex justify-center"><Spinner size="lg" /></div>
      ) : qcms.length === 0 ? (
        <EmptyState
          title="Aucun QCM disponible"
          description="Les QCM et devoirs en ligne publiés par les enseignants apparaîtront ici."
        />
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          {qcms.map((q) => (
            <Card key={q.id}>
              <div className="space-y-3">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <div className="flex items-center gap-2 flex-wrap">
                      <ClipboardCheck className="w-4 h-4 text-[#2329A8] dark:text-[#8aa4ff]" />
                      <Badge variant="info" size="sm">{q.matiere_libelle}</Badge>
                      <Badge variant="neutral" size="sm">{q.classe_libelle}</Badge>
                      <Badge variant="neutral" size="sm">{q.nb_questions} question(s)</Badge>
                    </div>
                    <h3 className="font-display text-sm font-bold text-[#181b2e] dark:text-white mt-1.5">{q.titre}</h3>
                  </div>
                  <Badge variant="warning" size="sm">/{q.bareme}</Badge>
                </div>

                {q.consignes && <p className="text-xs text-[#4e546d] dark:text-[#c7d0f0]">{q.consignes}</p>}

                <div className="flex items-center justify-between pt-2 border-t border-[#e5d8d0] dark:border-[#252d5c]">
                  <span className="text-[11px] text-[#848aa3]">
                    Durée : {q.duree_minutes} min · {q.nb_tentatives} copie(s)
                  </span>

                  {isEleve ? (
                    q.ma_tentative ? (
                      <Badge variant="success" size="sm">
                        Note obtenue : {q.ma_tentative.note_sur_bareme}/{q.bareme}
                      </Badge>
                    ) : (
                      <Button size="sm" onClick={() => { setReponses({}); setComposeQcmId(q.id); }}>
                        <Play className="w-3.5 h-3.5" />
                        Composer
                      </Button>
                    )
                  ) : (
                    <Button size="sm" variant="outline" isLoading={saving} onClick={() => handleImportNotes(q.id)}>
                      <Download className="w-3.5 h-3.5" />
                      Importer dans les notes
                    </Button>
                  )}
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}

      {/* Modal création QCM */}
      <Modal isOpen={createOpen} onClose={() => setCreateOpen(false)} title="Créer un QCM auto-corrigé">
        <form onSubmit={handleCreate} className="space-y-3 max-h-[75vh] overflow-y-auto pr-1">
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold mb-1">Classe *</label>
              <select required value={form.classe_id} onChange={(e) => setForm({ ...form, classe_id: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                <option value="">Sélectionner...</option>
                {classesOptions.map((c: any) => <option key={c.id} value={c.id}>{c.libelle}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Matière *</label>
              <select required value={form.matiere_id} onChange={(e) => setForm({ ...form, matiere_id: e.target.value })} className="w-full h-10 px-3 rounded-lg text-sm border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                <option value="">Sélectionner...</option>
                {matieresOptions.map((m: any) => <option key={m.id} value={m.id}>{m.libelle}</option>)}
              </select>
            </div>
          </div>

          <Input label="Titre du QCM *" required value={form.titre} onChange={(e) => setForm({ ...form, titre: e.target.value })} />
          <div className="grid grid-cols-2 gap-3">
            <Input label="Durée (min)" type="number" value={form.duree_minutes} onChange={(e) => setForm({ ...form, duree_minutes: e.target.value })} />
            <Input label="Barème" type="number" value={form.bareme} onChange={(e) => setForm({ ...form, bareme: e.target.value })} />
          </div>

          <div className="space-y-3 pt-2 border-t border-[#e5d8d0] dark:border-[#252d5c]">
            <div className="flex items-center justify-between">
              <span className="text-xs font-bold">Questions</span>
              <Button
                type="button"
                size="sm"
                variant="outline"
                onClick={() => setQuestions([...questions, { enonce: '', opt0: '', opt1: '', opt2: '', bonne: '0', points: '2' }])}
              >
                <Plus className="w-3.5 h-3.5" /> Question
              </Button>
            </div>
            {questions.map((q, idx) => (
              <div key={idx} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] space-y-2">
                <Input
                  label={`Question ${idx + 1} *`}
                  required
                  value={q.enonce}
                  onChange={(e) => {
                    const copy = [...questions];
                    copy[idx].enonce = e.target.value;
                    setQuestions(copy);
                  }}
                />
                <div className="grid grid-cols-3 gap-2">
                  <Input label="Choix A *" required value={q.opt0} onChange={(e) => { const c = [...questions]; c[idx].opt0 = e.target.value; setQuestions(c); }} />
                  <Input label="Choix B *" required value={q.opt1} onChange={(e) => { const c = [...questions]; c[idx].opt1 = e.target.value; setQuestions(c); }} />
                  <Input label="Choix C" value={q.opt2} onChange={(e) => { const c = [...questions]; c[idx].opt2 = e.target.value; setQuestions(c); }} />
                </div>
                <div className="grid grid-cols-2 gap-2">
                  <div>
                    <label className="block text-[11px] font-semibold mb-1">Bonne réponse</label>
                    <select value={q.bonne} onChange={(e) => { const c = [...questions]; c[idx].bonne = e.target.value; setQuestions(c); }} className="w-full h-9 px-2 rounded-lg text-xs border border-[#e5d8d0] dark:border-[#252d5c] bg-white dark:bg-[#0e132b]">
                      <option value="0">Choix A</option>
                      <option value="1">Choix B</option>
                      <option value="2">Choix C</option>
                    </select>
                  </div>
                  <Input label="Points" type="number" value={q.points} onChange={(e) => { const c = [...questions]; c[idx].points = e.target.value; setQuestions(c); }} />
                </div>
              </div>
            ))}
          </div>

          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>Annuler</Button>
            <Button type="submit" isLoading={saving}>Publier le QCM</Button>
          </div>
        </form>
      </Modal>

      {/* Modal composition Élève */}
      <Modal isOpen={composeQcmId !== null} onClose={() => setComposeQcmId(null)} title={composeData?.qcm?.titre || 'Composer le QCM'}>
        <div className="space-y-4 max-h-[75vh] overflow-y-auto">
          {(composeData?.questions || []).map((q: any, i: number) => (
            <div key={q.id} className="p-3 rounded-xl bg-[#faf6f3] dark:bg-[#1a2147] space-y-2">
              <p className="text-xs font-bold text-[#181b2e] dark:text-white">
                {i + 1}. {q.enonce} ({q.points} pt)
              </p>
              <div className="space-y-1.5">
                {q.options.map((opt: string, optIdx: number) => (
                  <label key={optIdx} className="flex items-center gap-2 text-xs cursor-pointer">
                    <input
                      type="radio"
                      name={`q-${q.id}`}
                      checked={reponses[String(q.id)] === optIdx}
                      onChange={() => setReponses({ ...reponses, [String(q.id)]: optIdx })}
                    />
                    <span>{opt}</span>
                  </label>
                ))}
              </div>
            </div>
          ))}
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setComposeQcmId(null)}>Annuler</Button>
            <Button type="button" isLoading={saving} onClick={handleSubmitEleve}>
              Soumettre et corriger
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
};
