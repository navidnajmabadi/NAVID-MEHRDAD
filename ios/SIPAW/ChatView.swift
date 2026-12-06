import SwiftUI
import PhotosUI
import Combine

struct ChatMessage: Identifiable, Equatable {
    let id: Int
    let fromMe: Bool
    let body: String
    let choices: [String]
    var links: [ChatLink] = []
}

/// A button SIPO shows under a reply ("Open Lost mode", "Add a photo of Maloos").
struct ChatLink: Identifiable, Equatable {
    var id: String { url }
    let url: String
    let label: String
    let external: Bool
}

/// A page of our own site opened from a chat button.
struct ChatPage: Identifiable { let id = UUID(); let path: String }

/// SIPO chat, native: the same server chat as the website (same memory, same pet), shown in a native screen.
struct ChatView: View {
    @EnvironmentObject var api: API
    @State private var messages: [ChatMessage] = []
    @State private var threadId = 0
    @State private var petName = ""
    @State private var text = ""
    @State private var sending = false
    @State private var note = ""
    @State private var picked: PhotosPickerItem?
    @State private var loaded = false
    @State private var page: ChatPage?
    @Environment(\.openURL) private var openURL
    private let poll = Timer.publish(every: 8, on: .main, in: .common).autoconnect()

    var body: some View {
        NavigationStack {
            VStack(spacing: 0) {
                ScrollViewReader { proxy in
                    ScrollView {
                        LazyVStack(spacing: 8) {
                            if !loaded { ProgressView().padding(.top, 40) }
                            if loaded && messages.isEmpty { hello }
                            ForEach(messages) { m in bubble(m).id(m.id) }
                            if sending { typing }
                        }
                        .padding(12)
                    }
                    .onChange(of: messages) { _, _ in
                        if let last = messages.last { withAnimation { proxy.scrollTo(last.id, anchor: .bottom) } }
                    }
                }
                if !note.isEmpty { Text(note).font(.footnote).foregroundStyle(.red).padding(.horizontal, 12) }
                composer
            }
            .background(Theme.bg.ignoresSafeArea())
            .safeAreaInset(edge: .top, spacing: 0) { header }
            .toolbar(.hidden, for: .navigationBar)
        }
        .task {
            await load()
            await greet()
        }
        .onReceive(poll) { _ in Task { await refresh() } }
        .sheet(item: $page, onDismiss: { Task { await refresh() } }) { p in
            NavigationStack {
                WebScreen(path: p.path, title: "")
                    .toolbar { ToolbarItem(placement: .topBarTrailing) { Button("Done") { page = nil } } }
            }
            .environmentObject(api)
        }
        .onChange(of: picked) { _, item in
            guard let item else { return }
            Task { await upload(item) }
        }
    }

    private func bubble(_ m: ChatMessage) -> some View {
        VStack(alignment: m.fromMe ? .trailing : .leading, spacing: 6) {
            Text(m.body)
                .padding(.horizontal, 12).padding(.vertical, 9)
                .background(m.fromMe ? Theme.blue : Theme.panel, in: RoundedRectangle(cornerRadius: 20))
                .overlay(RoundedRectangle(cornerRadius: 20).stroke(m.fromMe ? Color.clear : Theme.line))
                .foregroundStyle(m.fromMe ? Color.white : Theme.text)
                .frame(maxWidth: 300, alignment: m.fromMe ? .trailing : .leading)
            if !m.fromMe, !m.links.isEmpty {
                ForEach(m.links) { l in
                    Button { open(l) } label: {
                        Label(l.label, systemImage: l.external ? "arrow.up.right.square" : "arrow.right.circle.fill")
                            .font(.subheadline.weight(.bold))
                            .padding(.horizontal, 14).padding(.vertical, 10)
                            .frame(minHeight: 44)
                            .background(Theme.blue, in: Capsule())
                            .foregroundStyle(.white)
                    }
                }
            }
            if !m.fromMe, m.id == messages.last?.id, !m.choices.isEmpty {
                FlowButtons(items: m.choices) { c in Task { await send(c) } }
            }
        }
        .frame(maxWidth: .infinity, alignment: m.fromMe ? .trailing : .leading)
    }

    private var typing: some View {
        HStack(spacing: 10) {
            Image("SipoListening").resizable().scaledToFit().frame(width: 44, height: 44)
            PawTrail(size: 60)
            Text("SIPO is thinking…").font(.footnote).foregroundStyle(Theme.sub)
            Spacer()
        }.padding(.horizontal, 6)
    }

    private var header: some View {
        HStack(spacing: 12) {
            Image("SipoIdle").resizable().scaledToFit().frame(width: 46, height: 46)
                .background(Theme.raised, in: Circle()).clipShape(Circle()).accessibilityHidden(true)
            VStack(alignment: .leading, spacing: 1) {
                Text("SIPO").font(.title3.weight(.heavy))
                Text(petName.isEmpty ? "Your pet's companion" : "Looking after \(petName)").font(.footnote).foregroundStyle(Theme.sub)
            }
            Spacer()
            Wordmark(width: 62)
        }
        .padding(.horizontal, 16).padding(.vertical, 8)
        .background(Theme.bg)
        .overlay(alignment: .bottom) { Rectangle().fill(Theme.line).frame(height: 1) }
    }

    private var hello: some View {
        VStack(spacing: 12) {
            Image("SipoHappy").resizable().scaledToFit().frame(width: 190)
            Text("Hi, I’m SIPO 👋").font(.title2.weight(.heavy))
            Text("Tell me what happened with \(petName.isEmpty ? "your pet" : petName), or ask what is due.")
                .multilineTextAlignment(.center).foregroundStyle(Theme.sub)
        }
        .padding(.top, 40).padding(.horizontal, 24)
    }

    private var composer: some View {
        VStack(spacing: 4) {
        HStack(spacing: 8) {
            PhotosPicker(selection: $picked, matching: .images) {
                Image(systemName: "photo.badge.plus").font(.title3).frame(width: 40, height: 40)
            }
            .accessibilityLabel("Send a photo, for example lab results")
            TextField("Tell SIPO about \(petName.isEmpty ? "your pet" : petName)…", text: $text, axis: .vertical)
                .lineLimit(1...4)
                .fieldBox()
            Button { Task { await send(text) } } label: {
                Image(systemName: "arrow.up").font(.headline).foregroundStyle(.white).frame(width: 44, height: 44).background(Theme.blue, in: Circle())
            }
            .disabled(sending || text.trimmingCharacters(in: .whitespaces).isEmpty)
            .accessibilityLabel("Send")
        }
        .padding(.horizontal, 10).padding(.top, 10)
            Text("SIPO is AI and can make mistakes. Check with your vet.")
                .font(.system(size: 11.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                .lineLimit(1).minimumScaleFactor(0.8)
                .frame(maxWidth: .infinity).padding(.horizontal, 16).padding(.bottom, 16)
        }
        .background(Theme.bg)
    }

    // MARK: server

    private func present(_ list: [[String: Any]]) -> [ChatMessage] {
        list.compactMap { m in
            guard let id = m["id"] as? Int, let body = m["body"] as? String else { return nil }
            let choices = (m["choices"] as? [String]) ?? ((m["choices"] as? [[String: Any]])?.compactMap { $0["label"] as? String ?? $0["text"] as? String }) ?? []
            let links = ((m["links"] as? [[String: Any]]) ?? []).compactMap { l -> ChatLink? in
                guard let u = l["url"] as? String, let t = l["label"] as? String else { return nil }
                return ChatLink(url: u, label: t, external: l["external"] as? Bool ?? false)
            }
            return ChatMessage(id: id, fromMe: (m["role"] as? String) == "user", body: body, choices: choices, links: links)
        }
    }

    private func load() async {
        defer { loaded = true }
        guard let r = try? await api.request("api/si/thread.php"), r.json["ok"] as? Bool == true else { note = "Could not load the chat. Check your connection."; return }
        if let t = r.json["thread"] as? [String: Any] {
            threadId = t["id"] as? Int ?? 0
            petName = ((t["pet"] as? [String: Any])?["name"] as? String) ?? ""
        }
        messages = present(r.json["messages"] as? [[String: Any]] ?? [])
    }

    private func greet() async {
        guard threadId > 0 else { return }
        sending = true
        _ = try? await api.request("api/si/greet.php", method: "POST", body: ["thread_id": threadId])
        sending = false
        await refresh()
    }

    private func refresh() async {
        guard threadId > 0, !sending else { return }
        let after = messages.last?.id ?? 0
        guard let r = try? await api.request("api/si/messages.php?thread_id=\(threadId)&after_id=\(after)"), r.json["ok"] as? Bool == true else { return }
        let fresh = present(r.json["messages"] as? [[String: Any]] ?? [])
        if !fresh.isEmpty { messages += fresh.filter { n in !messages.contains(where: { $0.id == n.id }) } }
    }

    private func send(_ raw: String) async {
        let body = raw.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !body.isEmpty, threadId > 0 else { return }
        sending = true; note = ""; text = ""
        defer { sending = false }
        messages.append(ChatMessage(id: -Int(Date().timeIntervalSince1970), fromMe: true, body: body, choices: []))
        do {
            let r = try await api.request("api/si/send.php", method: "POST", body: ["thread_id": threadId, "body": body])
            if r.json["ok"] as? Bool != true {
                note = r.json["error"] as? String ?? "SIPO could not answer. Please try again."
            }
            await load()
        } catch { note = "No connection. Please try again." }
    }

    private func open(_ l: ChatLink) {
        if l.external || l.url.hasPrefix("http") {
            if let u = URL(string: l.url) { openURL(u) }
        } else {
            page = ChatPage(path: l.url)
        }
    }

    private func upload(_ item: PhotosPickerItem) async {
        defer { picked = nil }
        guard threadId > 0, let data = try? await item.loadTransferable(type: Data.self) else { return }
        sending = true; note = ""
        defer { sending = false }
        let jpeg = UIImage(data: data)?.jpegData(compressionQuality: 0.85) ?? data   // phone photos can be HEIC
        let r = (try? await api.upload(data: jpeg, filename: "photo.jpg", mime: "image/jpeg", threadId: threadId)) ?? [:]
        if r["ok"] as? Bool != true { note = r["error"] as? String ?? "Could not read that photo." }
        await load()
    }
}

/// Answer buttons SIPO offers instead of typing.
struct FlowButtons: View {
    let items: [String]
    let tap: (String) -> Void
    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            ForEach(items, id: \.self) { c in
                Button(c) { tap(c) }
                    .font(.subheadline.weight(.semibold))
                    .padding(.horizontal, 12).padding(.vertical, 8)
                    .background(Theme.panel, in: Capsule())
                    .overlay(Capsule().stroke(Theme.blue))
            }
        }
    }
}
