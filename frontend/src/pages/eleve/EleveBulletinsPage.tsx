import React, { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Download, FileText } from 'lucide-react';
import { eleveService } from '../../services/eleveService';
import { Card } from '../../components/ui/Card';
import { Button } from '../../components/ui/Button';
import { Badge } from '../../components/ui/Badge';
import { Spinner } from '../../components/ui/Spinner';
import { EmptyState } from '../../components/ui/EmptyState';
import { useToast } from '../../components/ui/Toast';
import { formatDate } from '../../utils/formatters';

export const EleveBulletinsPage: React.FC = () => {
  const { error: toastError } = useToast();
  const [downloadingId, setDownloadingId] = useState<number | null>(null);

  const { data: bulletins = [], isLoading } = useQuery({
    queryKey: ['eleve-bulletins'],
    queryFn: () => eleveService.getBulletins(),
  });

  const handleDownload = async (id: number, periode: string) => {
    setDownloadingId(id);
    try {
      await eleveService.telechargerBulletinPdf(id, periode);
    } catch {
      toastError('Erreur lors du téléchargement du bulletin PDF.');
    } finally {
      setDownloadingId(null);
    }
  };

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement de vos bulletins..." />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <h2 className="font-display text-xl font-bold text-[#2329A8]">Mes Bulletins Publiés</h2>
        <p className="text-xs text-[#5a607a] mt-1">
          Consultez et téléchargez vos bulletins scolaires officiels signés par QR code.
        </p>
      </div>

      {bulletins.length === 0 ? (
        <EmptyState
          title="Aucun bulletin publié"
          description="Vos bulletins apparaîtront ici dès leur publication officielle par la direction."
        />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {bulletins.map((b) => (
            <Card key={b.id}>
              <div className="space-y-4">
                <div className="flex items-start justify-between gap-2">
                  <div className="flex items-center gap-2.5">
                    <div className="w-10 h-10 rounded-xl bg-[#eef2ff] text-[#2329A8] flex items-center justify-center">
                      <FileText className="w-5 h-5" />
                    </div>
                    <div>
                      <p className="font-display text-sm font-bold text-[#181b2e]">{b.periode}</p>
                      <p className="text-[11px] text-[#5a607a]">{b.annee_scolaire || ''}</p>
                    </div>
                  </div>
                  <Badge variant="success">Publié</Badge>
                </div>

                <div className="p-3 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] flex items-center justify-between">
                  <div>
                    <p className="text-[11px] text-[#5a607a]">Moyenne générale</p>
                    <p className="font-display text-lg font-extrabold text-[#2329A8]">
                      {b.moyenne_generale !== null
                        ? `${b.moyenne_generale.toFixed(2).replace('.', ',')} / 20`
                        : '—'}
                    </p>
                  </div>
                  <div className="text-right">
                    <p className="text-[11px] text-[#5a607a]">Rang</p>
                    <p className="text-sm font-bold text-[#181b2e]">
                      {b.rang ? `${b.rang}e${b.effectif ? ` / ${b.effectif}` : ''}` : '—'}
                    </p>
                  </div>
                </div>

                {b.publie_le && (
                  <p className="text-[11px] text-[#848aa3]">Publié le {formatDate(b.publie_le)}</p>
                )}

                <Button
                  variant="primary"
                  size="sm"
                  className="w-full"
                  isLoading={downloadingId === b.id}
                  onClick={() => handleDownload(b.id, b.periode)}
                >
                  <Download className="w-4 h-4" />
                  Télécharger PDF
                </Button>
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
};
