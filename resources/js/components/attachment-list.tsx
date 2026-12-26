import { FileText } from 'lucide-react';
import { Skeleton } from '@/components/ui/skeleton';
import { AttachmentItem } from '@/types';

export default function AttachmentList({
    attachments,
}: {
    attachments: AttachmentItem[];
}) {
    if (attachments.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap gap-3">
            {attachments.map((file) => (
                <a
                    key={file.id}
                    href={file.url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="w-24 text-xs"
                >
                    {file.is_image && file.status === 'pending' && (
                        <Skeleton className="size-24 rounded-md" />
                    )}

                    {file.is_image &&
                        file.status === 'processed' &&
                        file.thumbnail_url && (
                            <img
                                src={file.thumbnail_url}
                                alt={file.name}
                                className="size-24 rounded-md object-cover"
                            />
                        )}

                    {(!file.is_image || file.status === 'failed') && (
                        <div className="flex size-24 items-center justify-center rounded-md border">
                            <FileText className="size-6 text-muted-foreground" />
                        </div>
                    )}

                    <p className="mt-1 truncate">
                        {file.status === 'pending' ? 'Processing…' : file.name}
                    </p>
                </a>
            ))}
        </div>
    );
}
