<?php

return [
    'name' => 'Ad',
    'slug' => 'Kısa adres',
    'description' => 'Açıklama',
    'parent' => 'Üst kategori',
    'position' => 'Sıra',
    'category' => 'Kategori',
    'placement' => 'Yerleşim',
    'image' => 'Görsel',
    'url' => 'Bağlantı',
    'starts_at' => 'Başlangıç',
    'ends_at' => 'Bitiş',
    'reason' => 'Yasaklama nedeni',
    'role' => 'Rol',

    'category_created' => 'Kategori eklendi.',
    'category_updated' => 'Kategori güncellendi.',
    'category_deleted' => 'Kategori silindi.',
    'category_has_children' => 'Alt kategorisi olan bir kategori silinemez. Önce alt kategorileri taşı ya da sil.',
    'category_has_discussions' => 'İçinde konu olan (silinmişler dahil) bir kategori silinemez. Önce konuları başka bir kategoriye taşı.',
    'parent_invalid' => 'Üst kategori olarak yalnızca başka bir ana kategori seçilebilir.',
    'parent_has_children' => 'Alt kategorisi olan bir kategori başka bir kategorinin altına alınamaz.',

    'ad_created' => 'Reklam eklendi.',
    'ad_updated' => 'Reklam güncellendi.',
    'ad_deleted' => 'Reklam silindi.',

    'user_banned' => 'Üye yasaklandı.',
    'user_unbanned' => 'Yasak kaldırıldı.',
    'role_changed' => 'Rol güncellendi.',
    'banned_cannot_be_staff' => 'Yasaklı üyeye yetki verilemez. Önce yasağı kaldır.',
    'avatar_removed' => 'Avatar kaldırıldı.',

    'report_resolved' => 'Bildirim çözüldü olarak işaretlendi.',

    'pinned' => 'Konu sabitlendi.',
    'unpinned' => 'Konunun sabiti kaldırıldı.',
    'locked' => 'Konu kilitlendi.',
    'unlocked' => 'Konunun kilidi açıldı.',
    'moved' => 'Konu taşındı.',
    'discussion_restored' => 'Konu geri alındı.',
    'comment_restored' => 'Yorum geri alındı.',
];
